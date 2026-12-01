# Diretrizes de Desenvolvimento (Regras de Ouro)

> **REGRA FINAL SUPREMA (A prioridade do projeto):** 
> *Não tente impressionar criando centenas de arquivos rapidamente.* O objetivo não é volume, é excelência. O código deve, nesta exata ordem:
> 1. Funcionar 
> 2. Estar organizado 
> 3. Ser Seguro 
> 4. Ser Manutenível 
> 5. Ser Fiel às Referências Visuais (Screenshots são lei, nunca substitua por templates genéricos)
> 6. Ser Escalável.
> O ciclo de qualquer alteração de impacto é estrito: **ANALISE → PLANEJE → IMPLEMENTE → TESTE → DOCUMENTE.**

Este documento concentra as premissas inegociáveis de engenharia de software e UX/UI deste projeto. Nenhuma destas regras deve ser ignorada em prol de velocidade.

As regras abaixo são **DIRETRIZES ESTRITAS** e nunca devem ser violadas durante o desenvolvimento deste projeto. O descumprimento destas diretrizes pode resultar em bugs silenciosos, dívida técnica incontrolável e problemas graves de arquitetura e segurança.

## O Que NUNCA Fazer:

1. **NUNCA apagar código sem entender.**
   *Risco:* Remoção acidental de fluxos vitais ou rotinas de segurança adjacentes.

2. **NUNCA substituir arquitetura sem necessidade.**
   *Risco:* Aumenta a complexidade e quebra o padrão MVC e os Services já definidos.

3. **NUNCA criar arquivos duplicados.**
   *Risco:* Lógica espalhada (DRY violation) dificultando a manutenção futura.

4. **NUNCA criar controllers gigantes.**
   *Risco:* Acoplamento alto; a lógica de negócio deve ir para os *Services*, mantendo os controllers finos e focados apenas em Request/Response.

5. **NUNCA colocar toda lógica no controller.**
   *Risco:* Dificulta a reutilização e a testabilidade das funções de negócio isoladamente.

6. **NUNCA colocar toda lógica no JavaScript.**
   *Risco:* Expor regras sensíveis no frontend e criar brechas para usuários manipularem estados. O Javascript deve cuidar apenas de UI/UX.

7. **NUNCA colocar regras financeiras somente no frontend.**
   *Risco:* Crítico. Toda regra de transição (solicitação, visita), agenda e cálculo (deslocamento) **deve** ocorrer no backend.

8. **NUNCA confiar na validação do navegador.**
   *Risco:* Formulários (HTML5 validation) podem ser burlados facilmente. **Sempre** utilize Form Requests ou `$request->validate()` no Laravel.

9. **NUNCA criar dados fake como solução definitiva.**
   *Risco:* Seeders fake e dados chumbados são apenas para ambiente de desenvolvimento (`local`). A produção não pode carregar sujeira.

10. **NUNCA instalar dezenas de dependências desnecessárias.**
    *Risco:* Inchaço no bundle/composer, problemas futuros com atualizações de versão e brechas de vulnerabilidades (Supply Chain attacks).

11. **NUNCA ignorar erros.**
    *Risco:* Tratamentos com `try-catch` vazios ou que não disparam logs/retornos adequados (Silent failures).

12. **NUNCA mascarar erros.**
    *Risco:* Enganar a interface ou o usuário dizendo que deu sucesso quando a operação quebrou por baixo (ex: erro de Foreign Key não reportado).

13. **NUNCA comentar código incorreto em vez de corrigi-lo.**
    *Risco:* Acúmulo de código zumbi inútil que só polui os arquivos. Se estiver incorreto e inútil, apague-o ou reescreva-o da maneira correta.

## Protocolo de Correção de Erros (Debugging)

Quando qualquer erro for encontrado durante o desenvolvimento, **jamais** faça um patch superficial (gambiarra). Siga estritamente o pipeline de resolução de problemas:

1. **Reproduzir:** Garantir que o erro ocorre consistentemente e saber em quais condições.
2. **Identificar causa:** Analisar Stack Traces, variáveis no momento da quebra e comportamento inesperado.
3. **Verificar logs:** Checar o `laravel.log`, console do navegador ou saídas de erro.
4. **Verificar dependências:** Investigar se uma model associada, serviço externo ou estado anterior causou a quebra atual.
5. **Verificar fluxo:** Rastrear do Controller até o Service (e vice-versa).
6. **Corrigir causa raiz:** Atuar onde o erro verdadeiramente nasce (não fazer curativos apenas onde ele explode).
7. **Testar novamente:** Rodar testes automatizados e/ou realizar simulação manual para garantir o sucesso pleno.
8. **Documentar:** Caso a correção envolva uma decisão ou caso não-trivial, deve-se documentar na área apropriada.

14. **NUNCA crie dados "Hardcoded" em Views e Javascript se eles existirem no banco.**
    *Risco:* Preços, durações e dias de trabalho chumbados no HTML não atualizam quando o Admin altera o banco, causando divergências operacionais e financeiras graves. O Backend é sempre a **única autoridade**.

15. **NUNCA carregue listagens completas no frontend (Sem paginação).**
    *Risco:* O uso de `Model::all()` ou `Model::get()` para clientes, solicitações, visitas e históricos sobrecarrega o banco e trava o navegador. **Sempre** utilize paginação (`Model::paginate(15)`).

16. **NUNCA deixe a documentação defasada após uma Fase concluída.**
    *Risco:* A documentação perde o valor se não refletir a realidade. **Sempre** ao término de uma fase ou alteração estrutural, atualize os artefatos base (`ROADMAP.md`, `ARCHITECTURE.md`, `DATABASE.md`, `ROUTES.md`, `BUSINESS_RULES.md`). Se a fase demandou uma escolha técnica complexa que altera o paradigma do sistema, registre-a em `DECISIONS.md`.

17. **NUNCA finalize uma tarefa sem um Relatório de Entrega estruturado.**
    *Regra:* Ao concluir o código de uma fase, o desenvolvedor (ou agente) deve obrigatoriamente relatar a entrega no seguinte formato para garantir transparência plena:
    - **Implementado:** (Lista de funcionalidades)
    - **Arquivos criados:** (Lista de novos arquivos)
    - **Arquivos modificados:** (Lista de arquivos alterados)
    - **Banco:** (Migrations rodadas e alterações estruturais)
    - **Testes:** (Quais testes rodaram e o resultado)
    - **Próxima etapa:** (Qual a próxima fase natural do fluxo)

18. **Lidando com Regras Indefinidas ou Áreas Cinzentas:**
    - **Se a regra não for crítica e não bloquear o desenvolvimento:** Escolha uma solução razoável baseada em padrões de mercado, **documente-a** imediatamente no `BUSINESS_RULES.md`, e continue.
    - **Se a regra for estrutural, bloquear o desenvolvimento, ou possuir potencial impacto financeiro/risco de corromper dados:** PARE imediatamente. Não invente regras críticas silenciosamente. Solicite a decisão formal do líder/usuário do projeto antes de escrever código.

---

## Definition of Done (Critério de Conclusão)
Uma funcionalidade só poderá ser marcada como "Concluída" (`[x]`) no Roadmap ou Tasklist se, e somente se, todos os critérios abaixo estiverem satisfeitos:
1. **Frontend implementado** (UI padronizada conforme Design System).
2. **Backend implementado** (Controllers/Services utilizando arquitetura correta).
3. **Banco conectado** (Migrations rodadas, relacionamentos definidos, SSOT respeitado).
4. **Validação implementada** (FormRequests atuando de forma imbatível no backend).
5. **Autorização implementada** (Policies e Gates impedindo ações indevidas).
6. **Estados de interface implementados** (Loading, Success, Erro, Empty States com acessibilidade).
7. **Erros tratados** (Logs inseridos em falhas, mensagens amigáveis ao usuário).
8. **Integração funcionando** (Fluxo de ponta-a-ponta rodando sem quebras manuais).
9. **Testes relevantes executados** (Unitários e de Feature rodando `verde` sem comprometer o resto da suíte).

## Protocolo de Segurança em Refatorações e Alterações (Não Quebrar Funcionalidades Existentes)

Antes de alterar ou expandir qualquer funcionalidade já existente, é mandatório seguir o **Checklist de Impacto**:

1. **Identificar dependências:** O que consome este Model/Service?
2. **Verificar Rotas:** Há rotas de API, Admin ou Client apontando para o que será modificado?
3. **Verificar Controllers:** Quais controllers acionam essa funcionalidade?
4. **Verificar Views:** Qual o impacto visual ou dependência de variáveis no Blade?
5. **Verificar JavaScript:** O front-end (Alpine.js ou Vanilla) depende de algum ID, Classe ou JSON que será alterado?
6. **Verificar Migrations:** Vai quebrar algum banco existente? Se sim, criar nova migration, nunca editar a antiga se já estiver em produção (embora no local possamos dar refresh).
7. **Verificar Testes:** Rodar os testes *antes* para ver se está verde, e garantir que a alteração seja refletida nos testes (não deve quebrar o que já funcionava).

Somente **após** esse checklist, fazer a alteração. Se a alteração for, por design, quebrar algo em outra ponta, essa integração deve ser corrigida **no mesmo commit/momento**, e não adiada.

## Princípio de Modelagem de Dados

**Não crie uma estrutura de banco definitiva antes de analisar todas as telas fornecidas.** Telas e protótipos frequentemente revelam campos, estados e fluxos de negócio cruciais (como um status de pagamento, ícone ou restrição visual).

O pipeline obrigatório para novas funcionalidades é estruturado em 5 passos:
1. **ANALISAR:** Observar telas (screenshots), regras e mapear as necessidades reais.
2. **MODELAR:** Criar o modelo lógico de tabelas e relacionamentos sem ainda codificar.
3. **VALIDAR:** Confrontar o modelo mental com as restrições arquiteturais.
4. **MIGRAR:** Apenas agora codificar as *Migrations*.
5. **IMPLEMENTAR:** Desenvolver *Controllers*, *Services* e *Views* baseados em uma base de dados sólida e revisada.
