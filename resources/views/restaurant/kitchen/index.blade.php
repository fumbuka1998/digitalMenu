@extends('layouts.restaurant')

@section('title', 'Kitchen Display')
@section('page-title', 'Kitchen Display')
@section('page-subtitle', $branch ? $branch->name.' — live preparation board' : 'Select a branch to view kitchen orders.')

@section('page-header-actions')
    <div class="d-flex gap-2 align-items-center">
        @if ($branches->count() > 1)
            <form method="GET" action="/{{ $tenant->slug }}/kitchen" class="d-flex gap-2">
                <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}" @selected($branch?->id === $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
        <span class="badge bg-light text-dark border" id="kdsStatus">Connecting</span>
    </div>
@endsection

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if (! $branch)
            <div class="card"><div class="card-body text-muted">No accessible branch. Create or get assigned to a branch to view kitchen orders.</div></div>
        @else
            <div class="row g-3" id="kdsBoard">
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-header bg-warning-subtle"><h2 class="card-title mb-0">Received <span class="badge bg-warning text-dark ms-1" data-count="confirmed">0</span></h2></div>
                        <div class="card-body p-2" data-col="confirmed"></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-header bg-primary-subtle"><h2 class="card-title mb-0">Preparing <span class="badge bg-primary ms-1" data-count="preparing">0</span></h2></div>
                        <div class="card-body p-2" data-col="preparing"></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-header bg-success-subtle"><h2 class="card-title mb-0">Ready <span class="badge bg-success ms-1" data-count="ready">0</span></h2></div>
                        <div class="card-body p-2" data-col="ready"></div>
                    </div>
                </div>
            </div>
            <div class="text-muted small mt-2" id="kdsHint">Board updates automatically.</div>
        @endif
    </div>
@endsection

@if ($branch)
@push('scripts')
<script>
(function(){
  var tenantSlug = @json($tenant->slug);
  var branchId = @json($branch->id);
  var channelName = @json('tenant.'.$tenant->id.'.branch.'.$branch->id.'.kitchen');
  var csrf = @json(csrf_token());
  var dataUrl = '/' + tenantSlug + '/kitchen/data?branch_id=' + branchId;
  var POLL_MS = 10000;
  var RELOAD_DEBOUNCE_MS = 300;
  var pollingTimer = null;
  var reloadTimer = null;
  var loading = false;
  var subscribed = false;
  var activeChannel = null;
  var stopConnectionWatcher = null;
  var tearingDown = false;

  function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function minsSince(iso){ if(!iso) return ''; var d=(Date.now()-new Date(iso).getTime())/60000; return Math.max(0, Math.round(d)) + 'm'; }

  function setStatus(text, className){
    var st = document.getElementById('kdsStatus');
    if (!st) return;
    st.textContent = text;
    st.className = 'badge ' + className + ' border';
  }

  function setHint(text){
    var hint = document.getElementById('kdsHint');
    if (hint) hint.textContent = text;
  }

  function itemActions(item){
    var s = item.kitchen_status;
    var html = '';
    if (s === 'new') {
      html += '<button class="btn btn-sm btn-outline-primary kds-item-btn" data-id="'+esc(item.public_id)+'" data-status="preparing">Start</button>';
    } else if (s === 'preparing') {
      html += '<button class="btn btn-sm btn-success kds-item-btn" data-id="'+esc(item.public_id)+'" data-status="ready">Mark Ready</button>';
    } else if (s === 'ready') {
      html += '<span class="badge bg-success-subtle text-success">Ready</span>';
    } else if (s === 'served') {
      html += '<span class="badge bg-secondary-subtle text-secondary">Served</span>';
    } else if (s === 'cancelled') {
      html += '<span class="badge bg-danger-subtle text-danger">Cancelled</span>';
    }
    return html;
  }

  function render(orders){
    var cols = {confirmed:[], preparing:[], ready:[]};
    orders.forEach(function(o){ if(cols[o.status]) cols[o.status].push(o); });
    ['confirmed','preparing','ready'].forEach(function(st){
      var col = document.querySelector('[data-col="'+st+'"]');
      var badge = document.querySelector('[data-count="'+st+'"]');
      if(!col) return;
      if(badge) badge.textContent = cols[st].length;
      if(cols[st].length === 0){ col.innerHTML = '<div class="text-muted small p-2">No orders.</div>'; return; }
      col.innerHTML = cols[st].map(function(o){
        var items = (o.items||[]).map(function(it){
          var mods = (it.modifiers||[]).length ? '<div class="small text-muted">'+esc(it.modifiers.join(', '))+'</div>' : '';
          var note = it.note ? '<div class="small text-muted"><em>Note: '+esc(it.note)+'</em></div>' : '';
          return '<li class="list-group-item d-flex justify-content-between align-items-start gap-2">'
            + '<div><span class="fw-semibold">'+esc(it.quantity)+'</span> × '+esc(it.name)+mods+note+'</div>'
            + '<div class="text-nowrap">'+itemActions(it)+'</div></li>';
        }).join('');
        var meta = esc((o.order_type||'').replace('_',' ')) + ' · ' + esc(o.source||'') + (o.table ? ' · Table '+esc(o.table) : '') + (o.customer_name ? ' · '+esc(o.customer_name) : '');
        return '<div class="card mb-2 shadow-sm border">'
          + '<div class="card-body p-2">'
          + '<div class="d-flex justify-content-between"><div class="fw-semibold">'+esc(o.order_number)+'</div><div class="small text-muted" title="'+esc(o.placed_at||'')+'">'+esc(o.placed_human||'')+' · '+minsSince(o.placed_at)+' ago</div></div>'
          + '<div class="small text-muted mb-2">'+meta+'</div>'
          + '<ul class="list-group list-group-flush">'+items+'</ul>'
          + '<div class="mt-2 text-end"><a class="btn btn-sm btn-outline-secondary" href="/'+tenantSlug+'/orders/'+esc(o.public_id)+'">Details</a></div>'
          + '</div></div>';
      }).join('');
    });
  }

  function load(){
    if (loading || tearingDown) return;
    loading = true;
    fetch(dataUrl, {headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, cache: 'no-store'})
      .then(function(r){ if(!r.ok) throw new Error('fail'); return r.json(); })
      .then(function(j){
        render(j.orders||[]);
        var stamp = new Date().toLocaleTimeString();
        setStatus((subscribed ? 'Live · ' : 'Polling · ') + stamp, subscribed ? 'bg-success-subtle text-success' : 'bg-light text-dark');
      })
      .catch(function(){ setStatus('Reconnecting…', 'bg-warning-subtle text-warning'); })
      .finally(function(){ loading = false; });
  }

  function reloadSoon(){
    if (tearingDown || document.hidden) return;
    if (reloadTimer) clearTimeout(reloadTimer);
    reloadTimer = setTimeout(function(){ reloadTimer = null; load(); }, RELOAD_DEBOUNCE_MS);
  }

  function startPolling(){
    if (tearingDown || subscribed || pollingTimer !== null) return;
    pollingTimer = setInterval(function(){ if (!document.hidden) load(); }, POLL_MS);
  }

  function stopPolling(){
    if (pollingTimer === null) return;
    clearInterval(pollingTimer);
    pollingTimer = null;
  }

  function onSubscribed(){
    if (tearingDown) return;
    subscribed = true;
    stopPolling();
    setStatus('Live', 'bg-success-subtle text-success');
    setHint('Live updates active. Changes appear automatically.');
  }

  function onRealtimeFailure(){
    if (tearingDown) return;
    subscribed = false;
    startPolling();
    setStatus('Syncing…', 'bg-warning-subtle text-warning');
    setHint('Live connection interrupted. Automatic sync is active while reconnecting.');
  }

  function ensureRealtime(){
    if (tearingDown || activeChannel || document.hidden || !window.Echo || typeof window.Echo.private !== 'function') return;

    var connector = window.Echo.connector;
    if (connector && typeof connector.onConnectionChange === 'function') {
      stopConnectionWatcher = connector.onConnectionChange(function(status){
        if (status === 'disconnected' || status === 'reconnecting' || status === 'failed') onRealtimeFailure();
      });
    }

    activeChannel = window.Echo.private(channelName)
      .listen('.kitchen.item.status.changed', reloadSoon)
      .listen('.order.created', reloadSoon)
      .listen('.order.status.changed', reloadSoon)
      .subscribed(onSubscribed)
      .error(onRealtimeFailure);
  }

  function cleanup(){
    tearingDown = true;
    stopPolling();
    if (reloadTimer) clearTimeout(reloadTimer);
    if (stopConnectionWatcher) stopConnectionWatcher();
    if (activeChannel && window.Echo && typeof window.Echo.leaveChannel === 'function') {
      window.Echo.leaveChannel(channelName);
    }
    activeChannel = null;
  }

  document.addEventListener('click', function(e){
    var btn = e.target.closest('.kds-item-btn');
    if(!btn) return;
    e.preventDefault();
    btn.disabled = true;
    fetch('/'+tenantSlug+'/kitchen/items/'+btn.getAttribute('data-id')+'/status', {
      method:'POST',
      headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({kitchen_status: btn.getAttribute('data-status')})
    }).finally(function(){ load(); });
  });



  window.addEventListener('echo:ready', ensureRealtime);
  window.addEventListener('online', function(){
    if (tearingDown) return;
    load();
    if (!subscribed) startPolling();
    ensureRealtime();
  });
  document.addEventListener('visibilitychange', function(){
    if (tearingDown) return;
    if (document.hidden) {
      if (reloadTimer) clearTimeout(reloadTimer);
      reloadTimer = null;
      return;
    }
    load();
    if (!subscribed) startPolling();
    ensureRealtime();
  });
  window.addEventListener('pagehide', cleanup);
  window.addEventListener('beforeunload', cleanup);

  load();
  startPolling();
  ensureRealtime();
})();
</script>
@endpush
@endif
