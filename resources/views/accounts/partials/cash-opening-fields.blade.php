{{-- The fields of the opening balance: used the first time and to change it later. --}}
<div class="fm-grid">
  <div class="yq-field"><label for="{{ $prefix }}-date">Date *</label><input id="{{ $prefix }}-date" type="date" name="reconciled_on" required max="{{ now()->toDateString() }}" value="{{ $values['reconciled_on'] ?? '' }}"></div>
  <div class="yq-field"><label for="{{ $prefix }}-cash">Cash in hand *</label><input id="{{ $prefix }}-cash" type="number" name="counted_cash" min="0" step="0.01" inputmode="decimal" data-money required placeholder="Amount" value="{{ $values['counted_cash'] ?? '' }}"></div>
  <div class="yq-field"><label for="{{ $prefix }}-cheque">Cheques in hand *</label><input id="{{ $prefix }}-cheque" type="number" name="counted_cheque" min="0" step="0.01" inputmode="decimal" data-money required placeholder="Amount" value="{{ $values['counted_cheque'] ?? '' }}"></div>
  @foreach($banks as $bank)
  <div class="yq-field"><label for="{{ $prefix }}-bank-{{ $bank->id }}">{{ $bank->name }}</label><input id="{{ $prefix }}-bank-{{ $bank->id }}" type="number" name="banks[{{ $bank->id }}]" step="0.01" inputmode="decimal" placeholder="Bank balance" value="{{ $values['banks'][$bank->id] ?? '' }}"></div>
  @endforeach
  <div class="yq-field w8"><label for="{{ $prefix }}-notes">Remarks</label><textarea class="fm-grow" id="{{ $prefix }}-notes" name="notes" maxlength="2000" rows="1" placeholder="Your remarks">{{ $values['notes'] ?? '' }}</textarea></div>
</div>
