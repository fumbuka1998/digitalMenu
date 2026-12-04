@extends('layouts.restaurant')

@section('title', 'POS')
@section('page-title', 'Point of Sale')
@section('page-subtitle', $branch ? $branch->name : 'Select a branch to start taking orders.')

@section('page-header-actions')
    @if ($branches->count() > 1)
        <form method="GET" action="/{{ $tenant->slug }}/pos" class="d-flex gap-2">
            <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}" @selected($branch?->id === $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </form>
    @endif
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Could not submit order:</strong>
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if (! $branch)
            <div class="card"><div class="card-body text-muted">No accessible branch. Create a branch or ask an admin to assign you to one.</div></div>
        @else
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h2 class="card-title mb-0">Menu</h2>
                            <input type="text" id="posSearch" class="form-control form-control-sm" placeholder="Search items…" style="max-width:260px;">
                        </div>
                        <div class="card-body">
                            @forelse ($categories as $cat)
                                <div class="mb-4 pos-category">
                                    <h5 class="mb-2">{{ $cat->model->name }}</h5>
                                    <div class="row g-2">
                                        @foreach ($cat->items as $entry)
                                            @php $item = $entry->model; @endphp
                                            <div class="col-md-4 col-sm-6 pos-item-card" data-name="{{ strtolower($item->name) }}">
                                                <div class="border rounded p-2 h-100 {{ $entry->available ? '' : 'opacity-50' }}">
                                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                                        <div class="fw-semibold">{{ $item->name }}</div>
                                                        <div class="text-nowrap small">{{ number_format((float)$entry->price, 0) }} {{ $tenant->default_currency }}</div>
                                                    </div>
                                                    @if ($item->description)
                                                        <div class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($item->description, 60) }}</div>
                                                    @endif
                                                    @if (! $entry->available)
                                                        <span class="badge bg-secondary">Unavailable</span>
                                                    @else
                                                        <form method="POST" action="/{{ $tenant->slug }}/pos/cart/add" class="mt-1">
                                                            @csrf
                                                            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                                            <input type="hidden" name="menu_item_id" value="{{ $item->id }}">
                                                            @if ($item->modifierGroups->isEmpty())
                                                                <div class="d-flex gap-1">
                                                                    <input type="number" name="quantity" value="1" min="1" max="99" class="form-control form-control-sm" style="max-width:70px;">
                                                                    <button type="submit" class="btn btn-sm btn-dark flex-grow-1">Add</button>
                                                                </div>
                                                            @else
                                                                <details class="small">
                                                                    <summary class="btn btn-sm btn-outline-dark w-100 mb-1">Add with options</summary>
                                                                    @foreach ($item->modifierGroups as $group)
                                                                        <div class="mb-1">
                                                                            <div class="fw-semibold">{{ $group->name }} @if($group->is_required)<span class="text-danger">*</span>@endif</div>
                                                                            @if ($group->selection_type === 'single')
                                                                                <input type="hidden" name="modifiers[{{ $group->id }}][selection][group_id]" value="{{ $group->id }}">
                                                                                @foreach ($group->options as $opt)
                                                                                    <div class="form-check">
                                                                                        <input class="form-check-input" type="radio"
                                                                                               name="modifiers[{{ $group->id }}][selection][option_id]"
                                                                                               value="{{ $opt->id }}"
                                                                                               id="pos-mod-{{ $item->id }}-{{ $group->id }}-{{ $opt->id }}">
                                                                                        <label class="form-check-label" for="pos-mod-{{ $item->id }}-{{ $group->id }}-{{ $opt->id }}">
                                                                                            {{ $opt->name }}
                                                                                            @if((float)$opt->price_adjustment != 0)
                                                                                                (+{{ number_format((float)$opt->price_adjustment, 0) }})
                                                                                            @endif
                                                                                        </label>
                                                                                    </div>
                                                                                @endforeach
                                                                            @else
                                                                                @foreach ($group->options as $opt)
                                                                                    <div class="form-check">
                                                                                        <input class="form-check-input" type="checkbox"
                                                                                               name="modifiers[{{ $group->id }}][{{ $opt->id }}][option_id]"
                                                                                               value="{{ $opt->id }}"
                                                                                               id="pos-mod-{{ $item->id }}-{{ $group->id }}-{{ $opt->id }}">
                                                                                        <input type="hidden" name="modifiers[{{ $group->id }}][{{ $opt->id }}][group_id]" value="{{ $group->id }}">
                                                                                        <label class="form-check-label" for="pos-mod-{{ $item->id }}-{{ $group->id }}-{{ $opt->id }}">
                                                                                            {{ $opt->name }}
                                                                                            @if((float)$opt->price_adjustment != 0)
                                                                                                (+{{ number_format((float)$opt->price_adjustment, 0) }})
                                                                                            @endif
                                                                                        </label>
                                                                                    </div>
                                                                                @endforeach
                                                                            @endif
                                                                        </div>
                                                                    @endforeach
                                                                    <div class="d-flex gap-1 mt-1">
                                                                        <input type="number" name="quantity" value="1" min="1" max="99" class="form-control form-control-sm" style="max-width:70px;">
                                                                        <button type="submit" class="btn btn-sm btn-dark flex-grow-1">Add</button>
                                                                    </div>
                                                                </details>
                                                            @endif
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">No menu items available for this branch.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h2 class="card-title mb-0">Cart</h2>
                            @if (!empty($cart['lines']))
                                <form method="POST" action="/{{ $tenant->slug }}/pos/cart/clear">
                                    @csrf
                                    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="return confirm('Clear cart?')">Clear</button>
                                </form>
                            @endif
                        </div>
                        <div class="card-body">
                            @forelse ($cart['lines'] as $line)
                                <div class="border-bottom pb-2 mb-2">
                                    <div class="d-flex justify-content-between">
                                        <div class="fw-semibold">{{ $line['name'] }} @if(!$line['available'])<span class="badge bg-danger">unavail.</span>@endif</div>
                                        <div>{{ $line['total'] }}</div>
                                    </div>
                                    @if (!empty($line['modifiers']))
                                        <div class="small text-muted">{{ implode(', ', $line['modifiers']) }}</div>
                                    @endif
                                    @if ((float) $line['discount_total'] > 0)
                                        <div class="small text-success">Line discount: -{{ $line['discount_total'] }} {{ $tenant->default_currency }}</div>
                                        <div class="small fw-semibold">Net: {{ $line['total'] }} {{ $tenant->default_currency }}</div>
                                    @endif
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <form method="POST" action="/{{ $tenant->slug }}/pos/cart/update" class="d-flex gap-1 align-items-center">
                                            @csrf
                                            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                            <input type="hidden" name="line_id" value="{{ $line['line_id'] }}">
                                            <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="0" max="99" class="form-control form-control-sm" style="max-width:65px;">
                                            <button class="btn btn-sm btn-outline-dark">Set</button>
                                        </form>
                                        <form method="POST" action="/{{ $tenant->slug }}/pos/cart/remove">
                                            @csrf
                                            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                            <input type="hidden" name="line_id" value="{{ $line['line_id'] }}">
                                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>
                                    </div>
                                    @can('discounts.apply')
                                        <form method="POST" action="/{{ $tenant->slug }}/pos/cart/update" class="d-flex gap-1 align-items-center mt-1">
                                            @csrf
                                            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                            <input type="hidden" name="line_id" value="{{ $line['line_id'] }}">
                                            <input type="hidden" name="quantity" value="{{ $line['quantity'] }}">
                                            <input type="number" name="line_discount_total" value="{{ $line['discount_total'] }}" min="0" max="{{ $line['gross_total'] }}" step="0.01" class="form-control form-control-sm" style="max-width:110px;" aria-label="Line discount">
                                            <button class="btn btn-sm btn-outline-success">Set discount</button>
                                        </form>
                                    @endcan
                                </div>
                            @empty
                                <p class="text-muted mb-0">Cart is empty. Add items from the menu.</p>
                            @endforelse
                            <div class="d-flex justify-content-between fw-semibold mt-2">
                                <span>Subtotal</span>
                                <span>{{ $cart['subtotal'] }} {{ $tenant->default_currency }}</span>
                            </div>
                            <div class="text-muted small">Tax/service applied on submit based on settings.</div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h2 class="card-title mb-0">Checkout</h2></div>
                        <div class="card-body">
                            <form method="POST" action="/{{ $tenant->slug }}/pos/checkout" onsubmit="return confirm('Submit this order?')">
                                @csrf
                                <input type="hidden" name="branch_id" value="{{ $branch->id }}">

                                <div class="mb-2">
                                    <label class="form-label">Order Type</label>
                                    <select name="order_type" id="posOrderType" class="form-select form-select-sm" required>
                                        <option value="dine_in">Dine-in</option>
                                        <option value="takeaway">Takeaway</option>
                                        <option value="counter">Counter</option>
                                    </select>
                                </div>

                                <div class="mb-2" id="posTableWrap">
                                    <label class="form-label">Table</label>
                                    <select name="dining_table_id" class="form-select form-select-sm">
                                        <option value="">No table</option>
                                        @foreach ($tables as $t)
                                            <option value="{{ $t->id }}">{{ $t->table_number }}{{ $t->name ? ' - '.$t->name : '' }} ({{ $t->capacity }}){{ $t->activeSession ? ' - '.$t->activeSession->session_number : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label">Customer Name</label>
                                    <input type="text" name="customer_name" class="form-control form-control-sm" value="{{ old('customer_name') }}" maxlength="120">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="customer_phone" class="form-control form-control-sm" value="{{ old('customer_phone') }}" maxlength="40">
                                </div>
                                 <div class="mb-2">
                                     <label class="form-label">Note</label>
                                     <textarea name="customer_note" class="form-control form-control-sm" rows="2" maxlength="1000">{{ old('customer_note') }}</textarea>
                                 </div>
                                  @can('discounts.apply')
                                      <div class="row g-2 mb-2">
                                          <div class="col-5">
                                              <label class="form-label">Discount Type</label>
                                              <select name="discount_type" class="form-select form-select-sm">
                                                  <option value="">No discount</option>
                                                  <option value="fixed" @selected(old('discount_type') === 'fixed')>Fixed amount</option>
                                                  <option value="percent" @selected(old('discount_type') === 'percent')>Percentage</option>
                                              </select>
                                          </div>
                                          <div class="col-7">
                                              <label class="form-label">Discount Value</label>
                                              <input type="number" name="discount_value" class="form-control form-control-sm" value="{{ old('discount_value') }}" min="0" step="0.01" placeholder="0.00">
                                          </div>
                                      </div>
                                      <div class="mb-2">
                                          <label class="form-label">Coupon Code</label>
                                          <input type="text" name="coupon_code" class="form-control form-control-sm" value="{{ old('coupon_code') }}" maxlength="50" placeholder="Optional">
                                      </div>
                                      <div class="mb-2">
                                          <label class="form-label">Discount Reason <span class="text-danger">*</span></label>
                                          <input type="text" name="discount_reason" class="form-control form-control-sm" value="{{ old('discount_reason') }}" maxlength="500" placeholder="Required when applying a discount">
                                      </div>
                                      @if ($canApproveDiscount && $approvers->isNotEmpty())
                                          <div class="mb-2">
                                              <label class="form-label">Approved By</label>
                                              <select name="discount_approved_by_user_id" class="form-select form-select-sm">
                                                  <option value="">Select approver (required above limit)</option>
                                                  @foreach ($approvers as $approver)
                                                      <option value="{{ $approver->id }}" @selected(old('discount_approved_by_user_id') == $approver->id)>{{ $approver->name }}</option>
                                                  @endforeach
                                              </select>
                                          </div>
                                      @endif
                                  @endcan
                                 <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="send_to_kitchen" value="1" id="sendToKitchen" checked>
                                    <label class="form-check-label" for="sendToKitchen">Confirm & send to kitchen</label>
                                </div>

                                <button type="submit" class="btn btn-dark w-100" {{ empty($cart['lines']) ? 'disabled' : '' }}>Submit Order</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(function(){
  var search = document.getElementById('posSearch');
  if (search) {
    search.addEventListener('input', function(){
      var q = this.value.toLowerCase();
      document.querySelectorAll('.pos-item-card').forEach(function(el){
        var name = el.getAttribute('data-name') || '';
        el.style.display = name.indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
  var type = document.getElementById('posOrderType');
  var tw = document.getElementById('posTableWrap');
  function toggleTable(){ if(!type||!tw) return; tw.style.display = (type.value === 'dine_in') ? '' : 'none'; }
  if(type){ type.addEventListener('change', toggleTable); toggleTable(); }
})();
</script>
@endpush
