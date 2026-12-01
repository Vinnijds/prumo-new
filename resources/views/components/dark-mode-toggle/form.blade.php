@props(['id', 'action'])
{{-- Formulário vazio do modo escuro, para o botão que fica dentro de outro formulário (atributo form=) --}}
<form id="{{ $id }}" method="POST" action="{{ $action }}" class="hidden">
    @csrf
    @method('PUT')
</form>
