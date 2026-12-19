@php
    $code = $exception->getStatusCode();
    $texts = Lang::has("errors.error_{$code}_title") ? $code : '500';
@endphp
<x-layouts.error :code="$code" :title="__('errors.error_'.$texts.'_title')" :text="__('errors.error_'.$texts.'_text')" />
