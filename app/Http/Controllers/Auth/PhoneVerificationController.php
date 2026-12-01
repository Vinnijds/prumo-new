<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\VerificationCodeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Http\Requests\SendVerificationCodeRequest;
use App\Http\Requests\VerifyCodeRequest;

/*
|--------------------------------------------------------------------------
| Login / cadastro do cliente pelo telefone
|--------------------------------------------------------------------------
| A empresa é escolhida antes (ou vem do endereço online) e cada empresa tem
| as próprias contas de cliente: o mesmo telefone pode ser cliente de várias,
| com cadastros separados.
| A verificação em 2 etapas (código de 4 dígitos enviado ao telefone) é
| controlada por OTP_ENABLED no .env (config services.otp.enabled).
| Desligada, o cliente entra direto após informar o telefone (e o nome, no
| primeiro acesso). Ligada, recebe o código pelo OTPServiceInterface — hoje
| só existe o canal de desenvolvimento (LogOtpChannel); produção precisa de um real.
*/
class PhoneVerificationController extends Controller
{
    public function login()
    {
        if ($user = auth()->user()) {
            return redirect()->route($user->isProfessional() ? 'app.professional.home' : 'app.home');
        }

        // Só a empresa escolhida aparece: o cliente de uma empresa não precisa saber das outras
        return view('auth.phone', ['business' => \App\Support\Company::business(), 'tab' => 'customer']);
    }

    /** Login do profissional: mesma tela, na área de sessão do profissional (cookie próprio). */
    public function professionalLoginPage()
    {
        if (auth()->user()?->isProfessional()) {
            return redirect()->route('app.professional.home');
        }

        return view('auth.phone', ['business' => \App\Support\Company::business(), 'tab' => 'professional']);
    }

    public function sendCode(SendVerificationCodeRequest $request)
    {
        $phone = preg_replace('/\D/', '', $request->phone);

        $throttleKey = 'send-otp:' . $phone . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            \Illuminate\Support\Facades\Log::warning('Limite de tentativas de login por telefone atingido para ' . self::mask($phone));
            return back()->withInput()->withErrors(['phone' => "Muitas requisições. Tente novamente em {$seconds} segundos."]);
        }

        $user = $this->customer($phone);

        // Verificação em 2 etapas por código (OTP_ENABLED): o código comprova a posse do telefone
        if (config('services.otp.enabled')) {
            if (!$user) {
                if (!$request->filled('name')) {
                    return back()->withInput()->withErrors(['name' => 'Como é sua primeira vez, precisamos do seu nome!']);
                }
                try {
                    $user = $this->createCustomer($phone, $request->name, Str::random(32), withPin: false);
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    $user = $this->customer($phone); // criada por outra requisição; o código enviado é que autentica
                }
            }

            app(VerificationCodeService::class)->generateAndSendCode($phone);
            \Illuminate\Support\Facades\Log::info('Código de verificação enviado para ' . self::mask($phone));
            RateLimiter::hit($throttleKey, 300);

            return redirect()->route('app.verify.page', ['phone' => $phone]);
        }

        return $this->loginWithPin($request, $phone, $user, $throttleKey);
    }

    /**
     * Login do cliente com PIN (sem provedor de SMS). Saber o telefone não basta:
     *  - 1º acesso (ou conta sem PIN, ex: cadastrada pelo admin): o cliente cria um PIN de 4 a 6 números;
     *  - depois: telefone + PIN. 5 erros bloqueiam o telefone nesta empresa por 15 minutos;
     *  - esqueceu: o admin redefine o PIN em Clientes e o próximo acesso cria outro.
     * Limite: o PIN não comprova a posse do número (isso exige SMS/WhatsApp, ver OTP_ENABLED).
     */
    private function loginWithPin(SendVerificationCodeRequest $request, string $phone, ?User $user, string $throttleKey)
    {
        $hasPin = $user && $user->pin_set_at;
        $step = $hasPin ? 'pin' : 'create';

        // Primeira etapa (só o telefone): pede o PIN ou a criação dele
        if (!$request->filled('pin')) {
            return back()->withInput($request->only('phone', 'name'))
                ->with('login_step', $step)->with('login_new', !$user);
        }

        $retry = fn (array $errors) => back()->withInput($request->only('phone', 'name'))
            ->with('login_step', $step)->with('login_new', !$user)->withErrors($errors);

        if ($hasPin) {
            $lockKey = 'customer-pin:' . \App\Support\Company::id() . '|' . $phone;
            if (RateLimiter::tooManyAttempts($lockKey, 5)) {
                $minutes = (int) ceil(RateLimiter::availableIn($lockKey) / 60);
                \Illuminate\Support\Facades\Log::warning('PIN bloqueado por tentativas erradas para ' . self::mask($phone));

                return $retry(['pin' => "Muitas tentativas erradas. Tente de novo em {$minutes} minuto(s) ou peça à empresa para redefinir o PIN."]);
            }
            if (!\Illuminate\Support\Facades\Hash::check((string) $request->pin, $user->password)) {
                RateLimiter::hit($lockKey, 15 * 60);

                return $retry(['pin' => 'PIN incorreto.']);
            }
            RateLimiter::clear($lockKey);
        } else {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'name' => [$user ? 'nullable' : 'required', 'string', 'max:255'],
                'pin' => ['required', 'digits_between:4,6', 'confirmed'],
            ], [
                'name.required' => 'Como é sua primeira vez, precisamos do seu nome!',
                'pin.digits_between' => 'O PIN deve ter de 4 a 6 números.',
                'pin.confirmed' => 'Os dois PINs não são iguais.',
            ]);
            $validator->after(function ($v) use ($request) {
                if (self::isWeakPin((string) $request->pin)) {
                    $v->errors()->add('pin', 'Escolha um PIN menos óbvio (evite números repetidos ou em sequência).');
                }
            });
            if ($validator->fails()) {
                return $retry($validator->errors()->toArray());
            }

            if ($user) {
                $user->forceFill(['password' => $request->pin, 'pin_set_at' => now()])->save();
            } else {
                try {
                    $user = $this->createCustomer($phone, $request->name, $request->pin, withPin: true);
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    // Outra requisição (ex: duplo clique) cadastrou este telefone agora: entra pelo PIN, nunca sem ele
                    return back()->withInput($request->only('phone'))->with('login_step', 'pin')->with('login_new', false)
                        ->withErrors(['pin' => 'Este telefone acabou de ser cadastrado. Entre com o seu PIN.']);
                }
            }
        }

        RateLimiter::hit($throttleKey, 60);
        $this->startCustomerSession($request, $user);
        \Illuminate\Support\Facades\Log::info("Cliente entrou com PIN: ID {$user->id}");

        return redirect()->intended(route('app.home'));
    }

    private function createCustomer(string $phone, string $name, string $secret, bool $withPin): User
    {
        // Transação própria: no PostgreSQL, a duplicidade (cadastro simultâneo) não invalida o resto da requisição
        $user = \Illuminate\Support\Facades\DB::transaction(fn () => User::forceCreate([
            'name' => $name,
            'email' => $phone . '@cliente.local', // único por empresa (cliente entra pelo telefone)
            'phone' => $phone,
            'password' => $secret,
            'pin_set_at' => $withPin ? now() : null,
            'role' => 'customer',
            'business_id' => \App\Support\Company::id(),
        ]));
        \Illuminate\Support\Facades\Log::info("Novo cliente cadastrado pelo telefone: ID {$user->id}");

        return $user;
    }

    /** PIN fácil de adivinhar: todos os números iguais ou em sequência (1234, 4321, 0000). */
    public static function isWeakPin(string $pin): bool
    {
        if (preg_match('/^(\d)\1+$/', $pin)) {
            return true;
        }

        return str_contains('0123456789', $pin) || str_contains('9876543210', $pin);
    }

    // Verificação em 2 etapas: tela e validação do código digitado pelo cliente (só com OTP_ENABLED)
    public function verifyPage(Request $request)
    {
        abort_unless(config('services.otp.enabled'), 404);

        if (!$request->has('phone')) {
            return redirect()->route('app.login');
        }

        return view('auth.verification-code', ['phone' => $request->phone]);
    }

    public function verifyCode(VerifyCodeRequest $request)
    {
        abort_unless(config('services.otp.enabled'), 404);

        $phone = preg_replace('/\D/', '', $request->phone);

        $bruteForceKey = 'verify-otp:' . $phone;

        if (RateLimiter::tooManyAttempts($bruteForceKey, 5)) {
            \Illuminate\Support\Facades\Log::warning('Tentativas de código bloqueadas para ' . self::mask($phone));
            return redirect()->route('app.login')->withErrors(['phone' => 'Muitas tentativas erradas. Solicite um novo.']);
        }

        $result = app(VerificationCodeService::class)->validateCode($phone, $request->code);

        if ($result['success']) {
            $user = $this->customer($phone) ?? abort(404);
            RateLimiter::clear($bruteForceKey);
            $this->startCustomerSession($request, $user);
            \Illuminate\Support\Facades\Log::info("Sessão iniciada via OTP para o usuário ID {$user->id}");
            return redirect()->intended(route('app.home'));
        }

        RateLimiter::hit($bruteForceKey, 600);
        \Illuminate\Support\Facades\Log::notice('Código de verificação incorreto para ' . self::mask($phone));
        return back()->withErrors(['code' => $result['error']]);
    }

    /** Login do instalador no app, por e-mail e senha. */
    public function professionalLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        // Só entra o profissional da empresa escolhida (ou do endereço online)
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password, 'role' => 'professional', 'business_id' => \App\Support\Company::id()])) {
            $request->session()->regenerate();
            \Illuminate\Support\Facades\Log::info('Profissional entrou no app: ID ' . Auth::id());
            return redirect()->intended(route('app.professional.home'));
        }

        // Sem conta ainda: se há pedido de cadastro nesta empresa (e a senha confere), conta em que pé ele está
        $application = \App\Models\ProfessionalApplication::where('email', mb_strtolower(trim($request->email)))
            ->whereIn('status', [\App\Models\ProfessionalApplication::PENDING, \App\Models\ProfessionalApplication::REJECTED])
            ->first();
        if ($application && \Illuminate\Support\Facades\Hash::check($request->password, $application->password)) {
            $message = $application->status === \App\Models\ProfessionalApplication::PENDING
                ? 'Seu cadastro ainda está em análise pela empresa. Você poderá entrar assim que for aprovado.'
                : 'Seu pedido de cadastro não foi aprovado pela empresa.' . ($application->rejection_reason ? ' Motivo: ' . $application->rejection_reason : '');

            return redirect()->route('app.professional.login.page')->withInput($request->only('email'))->withErrors(['email' => $message]);
        }

        return redirect()->route('app.professional.login.page')
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'E-mail ou senha incorretos.']);
    }
    /** Conta de cliente da empresa atual com este telefone. */
    private function customer(string $phone): ?User
    {
        return User::customersOfCurrentBusiness()->where('phone', $phone)->first();
    }

    private function startCustomerSession(Request $request, User $user): void
    {
        Auth::login($user);
        $request->session()->regenerate();
    }

    /** Telefone mascarado para logs (ex: 11*****8888). */
    private static function mask(string $phone): string
    {
        return strlen($phone) > 6 ? substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 6) . substr($phone, -4) : '***';
    }
}
