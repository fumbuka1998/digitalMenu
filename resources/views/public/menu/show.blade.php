@extends('public.menu.layout')

@section('title', 'Menu')

@section('content')
    @if ($categories->isEmpty())
        <div class="alert alert-info">Menu is being prepared. Please check back soon.</div>
    @else
        <div class="cat-nav mb-4 -mx-3 px-2">
            @foreach ($categories as $cat)
                <a href="#cat-{{ $cat->model->id }}">{{ $cat->model->name }}</a>
            @endforeach
        </div>

        @foreach ($categories as $cat)
            <section id="cat-{{ $cat->model->id }}" class="mb-5">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="tt-section-title mb-0">{{ $cat->model->name }}</h2>
                    <span class="text-muted small">{{ $cat->items->count() }} item{{ $cat->items->count() == 1 ? '' : 's' }}</span>
                </div>
                <div class="row g-3">
                    @foreach ($cat->items as $entry)
                        @php $item = $entry->model; @endphp
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="item-card {{ $entry->available ? '' : 'opacity-75' }}">
                                @if ($item->image_path)
                                    @php
                                        $primaryAlt = $item->images->first(fn ($galleryImage) => $galleryImage->path === $item->image_path)?->alt_text;
                                    @endphp
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($item->image_path) }}"
                                         alt="{{ $primaryAlt ?: $item->name }}"
                                         class="item-img"
                                         role="button" tabindex="0"
                                         data-bs-toggle="modal" data-bs-target="#menuImageLightbox"
                                         data-image-url="{{ \Illuminate\Support\Facades\Storage::url($item->image_path) }}"
                                         data-image-alt="{{ $primaryAlt ?: $item->name }}">
                                @endif
                                <div class="p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h3 class="h6 mb-0 fw-semibold">{{ $item->name }}</h3>
                                        @if ($entry->available)
                                            <span class="tt-pill"><i class="bi bi-check2-circle"></i>Available</span>
                                        @else
                                            <span class="badge badge-unavail rounded-pill">Unavailable</span>
                                        @endif
                                    </div>
                                    @if ($item->description)
                                        <p class="text-muted small mb-3">{{ $item->description }}</p>
                                    @else
                                        <div class="mb-3"></div>
                                    @endif

                                    @if ($item->images->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1 mb-3">
                                            @foreach ($item->images as $galleryImage)
                                                <div class="position-relative">
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($galleryImage->path) }}"
                                                         alt="{{ $galleryImage->alt_text ?: $item->name }}"
                                                         class="rounded border"
                                                         style="width:44px;height:44px;object-fit:cover;cursor:zoom-in;border-color:var(--tt-border)!important;"
                                                         role="button" tabindex="0"
                                                         data-bs-toggle="modal" data-bs-target="#menuImageLightbox"
                                                         data-image-url="{{ \Illuminate\Support\Facades\Storage::url($galleryImage->path) }}"
                                                         data-image-alt="{{ $galleryImage->alt_text ?: $item->name }}">
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="price">{{ number_format((float) $entry->price, 2) }} {{ $item->currency }}</span>
                                        @if ($entry->available)
                                            <button class="btn btn-sm btn-tt-primary px-3" type="button"
                                                    data-bs-toggle="collapse" data-bs-target="#item-form-{{ $item->id }}">
                                                Add to order
                                            </button>
                                        @endif
                                    </div>

                                    @if ($entry->available)
                                        <div class="collapse mt-3" id="item-form-{{ $item->id }}">
                                            <div class="p-3 rounded-3" style="background:var(--tt-surface-alt);border:1px solid var(--tt-border);">
                                                <form action="{{ route('public.menu.cart.add', ['token' => $token]) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="menu_item_id" value="{{ $item->id }}">
                                                    @foreach ($item->modifierGroups as $group)
                                                        <div class="mb-3">
                                                            <div class="fw-semibold small mb-1">
                                                                {{ $group->name }}
                                                                @if ($group->is_required)<span style="color:var(--tt-primary)">*</span>@endif
                                                                <span class="text-muted fw-normal">(pick {{ $group->min_select }}–{{ $group->max_select }})</span>
                                                            </div>
                                                            @foreach ($group->options as $opt)
                                                                <div class="form-check mb-1">
                                                                    <input class="form-check-input"
                                                                           type="{{ $group->selection_type === 'single' && $group->max_select == 1 ? 'radio' : 'checkbox' }}"
                                                                           name="modifiers[{{ $group->id }}_{{ $opt->id }}][option_id]"
                                                                           value="{{ $opt->id }}" id="opt-{{ $item->id }}-{{ $opt->id }}">
                                                                    <input type="hidden" name="modifiers[{{ $group->id }}_{{ $opt->id }}][group_id]" value="{{ $group->id }}">
                                                                    <label class="form-check-label small" for="opt-{{ $item->id }}-{{ $opt->id }}">
                                                                        {{ $opt->name }}
                                                                        @if ((float)$opt->price_adjustment > 0)
                                                                            <span class="text-muted">(+{{ number_format((float)$opt->price_adjustment, 2) }})</span>
                                                                        @endif
                                                                    </label>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endforeach
                                                    <div class="row g-2 align-items-end">
                                                        <div class="col-4">
                                                            <label class="form-label small mb-1">Qty</label>
                                                            <input type="number" name="quantity" value="1" min="1" max="99" class="form-control form-control-sm">
                                                        </div>
                                                        <div class="col-8">
                                                            <label class="form-label small mb-1">Note</label>
                                                            <input type="text" name="note" maxlength="500" class="form-control form-control-sm" placeholder="e.g. no onions">
                                                        </div>
                                                    </div>
                                                    <button type="submit" class="btn btn-tt-primary btn-sm w-100 mt-3">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif

    <div class="modal fade" id="menuImageLightbox" tabindex="-1" aria-label="Menu item image">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius:16px;overflow:hidden;border:1px solid var(--tt-border);">
                <div class="modal-body p-2 bg-white">
                    <img id="menuLightboxImage" src="" alt="" class="img-fluid w-100 rounded-3">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('menuImageLightbox').addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            const image = document.getElementById('menuLightboxImage');
            image.src = trigger.dataset.imageUrl || '';
            image.alt = trigger.dataset.imageAlt || '';
        });
    </script>
@endpush
