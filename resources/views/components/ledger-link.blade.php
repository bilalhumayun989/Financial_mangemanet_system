@props(['party' => null, 'account' => null, 'from' => null, 'to' => null])
{{-- Links its text to a ledger: a party (main + brokerage together) or one exact account. Plain text when neither is known. --}}
@if(($party || $account) && auth()->user()->hasAccess('selected-ledger'))<a class="r-link" title="Open ledger" href="{{ route('accounts.report', array_filter(['report' => 'selected-ledger', 'party_id' => $party, 'account_id' => $party ? null : $account, 'from' => $from?->toDateString(), 'to' => $to?->toDateString(), 'preview' => 1])) }}">{{ $slot }}</a>@else{{ $slot }}@endif
