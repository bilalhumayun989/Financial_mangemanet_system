@props(['title', 'subtitle', 'entries', 'saleContractIds', 'search' => ''])

{{-- Only the D.O.s whose bags are still in the godown. A confirmed one is marked lifted here. --}}
@php($mayLift = auth()->user()->hasAccess('day-book', 'edit'))
@php($bags = fn ($value) => rtrim(rtrim(number_format((float) $value, 3), '0'), '.'))
<div class="rp-paper">
  <div class="rp-paper-head"><h2>{{ $title }}</h2><p>{{ $subtitle }}</p></div>
  <div class="rp-divider"></div>
  <div class="rp-scroll"><table class="rp-table">
    <thead><tr><th>Date</th><th>D.O. / Reference</th><th>Buyer</th><th>Contract</th><th>Yarn SKU</th><th>Yarn Quality</th><th class="num">Not Lifted (Bags)</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      @forelse($entries as $entry)
      @php($number = $entry->delivery_order_number ?: $entry->reference ?: $entry->voucher_number ?: '—')
      <tr>
        <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
        <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $number }}</x-record-link></td>
        <td><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?: '—' }}</x-ledger-link></td>
        <td><x-record-link page="sale-contract" :id="$saleContractIds[$entry->contract_number] ?? null">{{ $entry->contract_number ?: '—' }}</x-record-link></td>
        <td><x-quality-link :quality="$entry->yarn_type">{{ $entry->quality_code ?: '—' }}</x-quality-link></td>
        <td><x-quality-link :quality="$entry->yarn_type">{{ $entry->yarn_type ?: $entry->description }}</x-quality-link></td>
        <td class="num">{{ $bags($entry->quantity) }}</td>
        <td>{{ $entry->confirmed_at ? 'Not lifted' : ($entry->posted ? 'Not confirmed' : 'Not posted') }}</td>
        <td>
          @if($entry->confirmed_at && $mayLift)
          <form method="post" action="{{ route('reports.day-book.complete', $entry) }}" onsubmit="return confirm(@js('Mark D.O. '.$number.' as lifted? Its '.$bags($entry->quantity).' bags leave the godown. This cannot be undone.'))">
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
      @empty
      <tr class="empty-row"><td colspan="9">{{ $search === '' ? 'No stock matches these filters. Every D.O. is lifted.' : 'No D.O. waiting to be lifted matches “'.$search.'”.' }}</td></tr>
      @endforelse
    </tbody>
    @if($entries->isNotEmpty())
    <tfoot><tr><th colspan="6">Total · {{ $entries->count() }} {{ $entries->count() === 1 ? 'D.O.' : 'D.O.s' }}</th><th class="num">{{ $bags($entries->sum('quantity')) }}</th><th></th><th></th></tr></tfoot>
    @endif
  </table></div>
</div>
