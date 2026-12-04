@php
    $names = array_keys($catalogue);
    // /services-ala-cart?type=1 to 4 opens Advisory, Corporate services, Capital or Technology, as on the live site.
    $active = $names[max(0, min(count($names) - 1, (int) request('type', 1) - 1))];
@endphp
<x-public-layout title="Services à la carte" description="Pick a business service, from advisory and corporate services to capital and technology, and send an inquiry. We connect you with a provider.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Services à la carte', null]]" />
    <x-ui.page-heading title="Services à la carte" lead="Pick a category, choose the service you need, then send an inquiry. We will connect you with a provider." icon="briefcase" />
    <x-ui.service-picker :catalogue="$catalogue" :details="$details" :active="$active" />
</x-public-layout>
