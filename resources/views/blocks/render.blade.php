{{-- Sayfa bloklarını sırayla çizer; numaralı bloklara § I, § II… verir. --}}
@php $n = 0; @endphp
@foreach ($blocks as $block)
    @php
        $data = $block['data'] ?? [];
        $numbered = ($data['numbered'] ?? false) && filled(tr($data['heading'] ?? null));
        $number = $numbered ? ++$n : null;
    @endphp
    @includeIf('blocks.'.$block['type'], ['data' => $data, 'number' => $number, 'anchor' => $data['anchor'] ?? null])
@endforeach
