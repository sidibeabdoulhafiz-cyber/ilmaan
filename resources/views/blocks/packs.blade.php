@php
    $categoryId = (int) ($data['category_id'] ?? 0);
    $blockPacks = $categoryId ? $packs->where('pack_category_id', $categoryId)->values() : $packs;
@endphp
@if ($blockPacks->isNotEmpty())
    @include('sections.packs', ['packs' => $blockPacks])
@endif
