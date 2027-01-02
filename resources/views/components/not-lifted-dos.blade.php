@props(['title', 'subtitle', 'entries', 'saleContractIds', 'search' => ''])

{{-- Each quality once, with the bags still in the godown. Its bags open a box of the parties that must lift them. --}}
@php($mayLift = auth()->user()->hasAccess('day-book', 'edit'))
@php($bags = fn ($value) => rtrim(rtrim(number_format((float) $value, 3), '0'), '.'))
@php($qualities = $entries->groupBy(fn ($entry) => $entry->yarn_type ?: $entry->description ?: 'Unspecified')->sortKeys(SORT_NATURAL | SORT_FLAG_CASE))
<style>
.nl-box{width:min(980px,calc(100vw - 32px));max-width:none;padding:22px;border:1px solid var(--line-strong);border-radius:12px;background:#fff;color:var(--ink)}
.nl-box::backdrop{background:rgba(31,68,121,.48)}
.nl-box header{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:14px}
.nl-box h2{font-size:18px;font-weight:800}
.nl-box header p{margin-top:3px;font-size:12.5px;color:var(--muted)}
.nl-box .rp-table{min-width:700px}
</style>
<div class="rp-paper">
  <div class="rp-paper-head"><h2>{{ $title }}</h2><p>{{ $subtitle }}</p></div>
  <div class="rp-divider"></div>
  <div class="rp-scroll"><table class="rp-table">
    <thead><tr><th>Yarn SKU</th><th>Yarn Quality</th><th class="num">Parties</th><th class="num">Not Lifted (Bags)</th></tr></thead>
    <tbody>
      @forelse($qualities as $quality => $waiting)
      <tr>
        <td><x-quality-link :quality="$quality">{{ $waiting->first(fn ($entry) => $entry->quality_code)?->quality_code ?: '—' }}</x-quality-link></td>
        <td><x-quality-link :quality="$quality">{{ $quality }}</x-quality-link></td>
        <td class="num">{{ $waiting->unique('party_id')->count() }}</td>
        <td class="num"><a class="r-link" href="#lift-{{ md5($quality) }}" data-lift-box role="button" aria-haspopup="dialog" title="See which parties must lift these bags">{{ $bags($waiting->sum('quantity')) }}</a></td>
      </tr>
      @empty
      <tr class="empty-row"><td colspan="4">{{ $search === '' ? 'No stock matches these filters. Every D.O. is lifted.' : 'No D.O. waiting to be lifted matches “'.$search.'”.' }}</td></tr>
      @endforelse
    </tbody>
    @if($entries->isNotEmpty())
    <tfoot><tr><th colspan="2">Total · {{ $qualities->count() }} {{ $qualities->count() === 1 ? 'quality' : 'qualities' }}</th><th class="num">{{ $entries->unique('party_id')->count() }}</th><th class="num">{{ $bags($entries->sum('quantity')) }}</th></tr></tfoot>
    @endif
  </table></div>
</div>

@foreach($qualities as $quality => $waiting)
<dialog class="nl-box" id="lift-{{ md5($quality) }}" aria-labelledby="lift-title-{{ md5($quality) }}">
  <header>
    <div><h2 id="lift-title-{{ md5($quality) }}">{{ $quality }}</h2><p>{{ $bags($waiting->sum('quantity')) }} bags not lifted yet. These parties must lift them.</p></div>
    <form method="dialog"><button class="rp-btn" type="submit">Close</button></form>
  </header>
  <div class="rp-scroll"><table class="rp-table">
    <thead><tr><th>Party</th><th>D.O.</th><th>Date</th><th>Contract</th><th class="num">Bags</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      @foreach($waiting->sortBy(fn ($entry) => [mb_strtolower((string) $entry->party?->name), $entry->entry_date->format('Y-m-d'), $entry->id]) as $entry)
      @php($number = $entry->delivery_order_number ?: $entry->reference ?: $entry->voucher_number ?: '—')
      <tr>
        <td><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?: '—' }}</x-ledger-link>@if($entry->isDirectDeal())<br><small>Supplied by {{ $entry->soldToParty?->name }}, not from our stock</small>@endif</td>
        <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $number }}</x-record-link></td>
        <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
        <td><x-record-link page="sale-contract" :id="$saleContractIds[$entry->contract_number] ?? null">{{ $entry->contract_number ?: '—' }}</x-record-link></td>
        <td class="num"><strong>{{ $bags($entry->quantity) }}</strong></td>
        <td>{{ $entry->confirmed_at ? 'Not lifted' : ($entry->posted ? 'Not confirmed' : 'Not posted') }}</td>
        <td>
          @if($entry->confirmed_at && $mayLift)
          <form method="post" action="{{ route('reports.day-book.complete', $entry) }}" data-lift-form onsubmit="return confirm(@js('Mark D.O. '.$number.' as lifted? Its '.$bags($entry->quantity).' bags leave the godown. This cannot be undone.'))">
            @csrf
            <button class="rp-lift" type="submit">Mark Lifted</button>
          </form>
          @elseif(! $entry->confirmed_at && $entry->posted && auth()->user()->hasAccess('dashboard'))
          <a class="r-link" href="{{ route('dashboard') }}#do-confirmations">Confirm first</a>
          @elseif(! $entry->confirmed_at && ! $entry->posted && auth()->user()->hasAccess('day-book'))
          <a class="r-link" href="{{ route('accounts.report', ['report' => 'day-book', 'transaction' => $entry->page, 'preview' => 1]) }}">Post first</a>
          @endif
        </td>
      </tr>
      @endforeach
    </tbody>
  </table></div>
</dialog>
@endforeach
<script>
(()=>{
  document.querySelectorAll('[data-lift-box]').forEach(link=>link.addEventListener('click',event=>{
    event.preventDefault();
    document.getElementById(link.hash.slice(1)).showModal();
  }));
  document.querySelectorAll('.nl-box').forEach(box=>{
    box.addEventListener('click',event=>{if(event.target===box)box.close()});
    // After Mark Lifted the page loads again; the same box opens while bags of that quality still wait.
    box.addEventListener('submit',event=>{if(event.target.matches('[data-lift-form]')&&!event.defaultPrevented)sessionStorage.setItem('{{ app(App\Demo\DemoSite::class)->browserKey('open-lift-box') }}',box.id)});
  });
  const reopen=sessionStorage.getItem('{{ app(App\Demo\DemoSite::class)->browserKey('open-lift-box') }}');
  sessionStorage.removeItem('{{ app(App\Demo\DemoSite::class)->browserKey('open-lift-box') }}');
  if(reopen)document.getElementById(reopen)?.showModal();
})();
</script>
