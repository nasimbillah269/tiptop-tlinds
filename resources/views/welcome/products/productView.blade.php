@extends(welcomeTheme().'layouts.app') @section('title')
<title>{{$product->seo_title?:websiteTitle($product->name)}}</title>
@endsection @section('SEO')
<meta name="title" property="og:title" content="{{$product->seo_title?:websiteTitle($product->name)}}" />
<meta name="description" property="og:description" content="{!!$product->seo_description?:general()->meta_description!!}" />
<meta name="keywords" content="{{$product->seo_keyword?:general()->meta_keyword}}" />
<meta name="image" property="og:image" content="{{asset($product->image())}}" />
<meta name="url" property="og:url" content="{{route('productView',$product->slug?:'no-title')}}" />
<link rel="canonical" href="{{route('productView',$product->slug?:'no-title')}}" />
@endsection @push('css')
<script>
    window.dataLayer = window.dataLayer || [];
    dataLayer.push({
        event: "page_view",
        page_category: "Product Details",
        page_title: "{{$product->name}}",
        page_url: "{{route('productView',$product->slug?:'no-title')}}"
    });
    dataLayer.push({
        event: "view_item",
        ecommerce: {
            items: [{
                item_id: "{{ $product->id }}",
                item_name: "{{ $product->name }}",
                currency: "{{ general()->currency }}",
                item_category: "{!! implode(' - ', $product->productCategories->pluck('name')->toArray()) !!}",
                item_brand: "{{ $product->brand ? $product->brand->name : '' }}",
                price: "{{ $product->offerPrice() }}",
                item_variant: "{{ $product->variant ?? '' }}",
            }]
        }
    });
    function addToCart(product) {
        window.dataLayer = window.dataLayer || [];
        var qty = $('#quantity').val() || 0;
        dataLayer.push({
            event: "add_to_cart",
            ecommerce: { items: [{ item_id: product.id, item_name: product.name, item_category: product.category_name, price: product.final_price, quantity: parseInt(qty, 10) }] }
        });
    }
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Product",
  "name": "{{ $product->name }}",
  "image": "{{ asset($product->image()) }}",
  "description": "{{ strip_tags($product->short_description) }}",
  "sku": "{{ $product->sku }}",
  "brand": { "@type": "Brand", "name": "{{ general()->title }}" },
  "offers": {
    "@type": "Offer",
    "url": "{{ url()->current() }}",
    "priceCurrency": "BDT",
    "price": "{{ number_format((float) $product->final_price, 2, '.', '') }}",
    "availability": "{{ $product->stock_status ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}"
  }
}
</script>
@endpush

@section('contents')
@php
    // Gallery: main image first, then gallery images (no duplicates)
    $galleryUrls = collect([$product->image()])
        ->merge($product->galleryFiles->map(fn ($f) => $f->image()))
        ->map(fn ($u) => ltrim($u, '/'))
        ->unique()->values();
    $isRunning = (bool) $product->running_feet;
    $unitLabel = $isRunning ? 'running ft' : 'sq ft';
    $price = (float) $product->offerPrice();
    $regular = (float) $product->regular_price;
    $savePct = $regular > $price && $regular > 0 ? round((($regular - $price) / $regular) * 100) : 0;
    $priceRange = $product->priceRange(); // e.g. "110-160 BDT"
    $categories = $product->productCategories;
    $phoneDigits = preg_replace('/[^0-9]/', '', general()->mobile ?? '');
    $waLink = whatsappLink('Hi, I am interested in: '.$product->name); // built here: $product is reused by the related-products loop below
@endphp

<div class="tt-page" style="padding-top:0;">
    <div class="container">

        <!-- Breadcrumb -->
        <nav class="tt-pd-crumb" aria-label="breadcrumb">
            <ol class="tt-breadcrumb">
                <li><a href="{{ route('index') }}">Home</a></li>
                @if($categories->first())
                <li><a href="{{ route('productCategory', $categories->first()->slug) }}">{{ $categories->first()->name }}</a></li>
                @endif
                <li aria-current="page" id="productBreadcrumb">{{ Str::limit($product->name, 48) }}</li>
            </ol>
        </nav>

        <div class="row g-4 g-lg-5 mt-1">
            <!-- ================= Gallery ================= -->
            <div class="col-lg-6">
                <div class="tt-gallery">
                    <div class="tt-gallery-stage">
                        <div class="tt-gallery-badges">
                            @if($savePct > 0)<span class="tt-pill sale">-{{ $savePct }}%</span>@endif
                            @if($product->bestSale)<span class="tt-pill"><i class="fas fa-crown"></i> Best seller</span>@endif
                        </div>

                        <div id="ttGallery" class="carousel slide" data-bs-ride="false" data-bs-touch="true">
                            <div class="carousel-inner">
                                @foreach($galleryUrls as $i => $url)
                                <div class="carousel-item {{ $i == 0 ? 'active' : '' }}">
                                    <div class="tt-zoom" data-index="{{ $i }}">
                                        <img src="{{ asset($url) }}" alt="{{ $product->name }} - image {{ $i + 1 }}" @if($i == 0) id="mainProductImage" fetchpriority="high" @else loading="lazy" @endif>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        @if($galleryUrls->count() > 1)
                        <button class="tt-gallery-nav prev" type="button" data-bs-target="#ttGallery" data-bs-slide="prev" aria-label="Previous image"><i class="fas fa-chevron-left"></i></button>
                        <button class="tt-gallery-nav next" type="button" data-bs-target="#ttGallery" data-bs-slide="next" aria-label="Next image"><i class="fas fa-chevron-right"></i></button>
                        @endif

                        <div class="tt-gallery-tools">
                            @if($galleryUrls->count() > 1)
                            <span class="tt-gallery-count"><i class="far fa-images"></i> <span id="ttGalleryIndex">1</span> / {{ $galleryUrls->count() }}</span>
                            @endif
                            <button type="button" class="tt-gallery-expand" id="ttGalleryExpand" aria-label="View full screen"><i class="fas fa-expand"></i></button>
                        </div>
                        <span class="tt-gallery-hint d-none d-lg-inline-flex"><i class="fas fa-magnifying-glass-plus me-1"></i> Hover to zoom</span>
                    </div>

                    @if($galleryUrls->count() > 1)
                    <div class="tt-thumbs" role="tablist" aria-label="Product images">
                        @foreach($galleryUrls as $i => $url)
                        <button type="button" class="tt-thumb {{ $i == 0 ? 'active' : '' }}" data-bs-target="#ttGallery" data-bs-slide-to="{{ $i }}" aria-label="Image {{ $i + 1 }}">
                            <img src="{{ asset($url) }}" alt="" loading="lazy">
                        </button>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>

            <!-- ================= Info ================= -->
            <div class="col-lg-6">
                <div class="tt-pd-info product-details-info">
                    @if($categories->count())
                    <div class="tt-pd-cats">
                        @foreach($categories as $c)
                        <a href="{{ route('productCategory', $c->slug ?: Str::slug($c->name)) }}" class="tt-pill">{{ $c->name }}</a>
                        @endforeach
                        @if($product->stock_status)<span class="tt-pill tt-pill-success"><i class="fas fa-circle-check"></i> Available</span>@endif
                    </div>
                    @endif

                    <h1 class="tt-pd-title" id="productName">{{ $product->name }}</h1>

                    <div class="tt-price-box" id="productPrice">
                        <span class="tt-price-now">{{ $priceRange }} <small>/ {{ $isRunning ? 'running ft' : 'sq ft' }}</small></span>
                    </div>

                    @if(trim(strip_tags($product->short_description)))
                    <div class="tt-pd-short">{!! $product->short_description !!}</div>
                    @endif

                    <div class="tt-trust">
                        <div><i class="fas fa-ruler-combined"></i> Free measurement in Dhaka</div>
                        <div><i class="fas fa-screwdriver-wrench"></i> Professional installation</div>
                        <div><i class="fas fa-scissors"></i> Custom made to your size</div>
                    </div>

                    <!-- Contact-only: no cart / online ordering -->
                    <div class="tt-card tt-calc tt-enquire" id="ttEnquire">
                        <div class="tt-calc-head">
                            <div>
                                <h3>Get a free quote</h3>
                                <p>Call or WhatsApp us with your window sizes. We will arrange a free measurement and give you an exact price.</p>
                            </div>
                        </div>
                        <div class="tt-contact-row">
                            @if($phoneDigits)
                            <a href="tel:+{{ $phoneDigits }}" class="tt-btn-outline"><i class="fas fa-phone"></i> Call for a quote</a>
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tt-btn tt-wa"><i class="fab fa-whatsapp"></i> Request a Quote</a>
                            @else
                            <a href="{{ url('contact-us') }}" class="tt-btn"><i class="fas fa-envelope"></i> Contact us</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= Tabs ================= -->
        <div class="tt-tabs">
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#description" type="button">Description</button></li>
            </ul>
            <div class="tab-content tt-card">
                <div class="tab-pane fade show active" id="description">
                    <div class="tt-rich product-description">{!! $product->description !!}</div>
                </div>
            </div>
        </div>

        <!-- ================= Related ================= -->
        @if($relatedProducts->count())
        <section class="tt-related">
            <div class="tt-related-head">
                <div>
                    <span class="tt-eyebrow" style="justify-content:flex-start;">You may also like</span>
                    <h2>Related products</h2>
                </div>
                @if($categories->first())
                <a href="{{ route('productCategory', $categories->first()->slug) }}" class="tt-view-all">View all <i class="fas fa-arrow-right"></i></a>
                @endif
            </div>
            <div class="row g-4">
                @foreach($relatedProducts as $product)
                <div class="col-xl-3 col-md-6 col-6">
                    @include(welcomeTheme().'products.includes.productCard')
                </div>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</div>

<!-- Mobile sticky buy bar -->
<div class="tt-buybar">
    <div class="tt-buybar-price"><b>{{ $priceRange }}</b><small>per {{ $unitLabel }}</small></div>
    @if($phoneDigits)
    <a href="tel:+{{ $phoneDigits }}" class="tt-btn-outline" aria-label="Call"><i class="fas fa-phone"></i></a>
    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tt-btn tt-wa"><i class="fab fa-whatsapp"></i> WhatsApp</a>
    @else
    <a href="{{ url('contact-us') }}" class="tt-btn"><i class="fas fa-envelope"></i> Contact us</a>
    @endif
</div>

<!-- Size guide modal -->
<div class="modal fade" id="exampleModalCenter" tabindex="-1" aria-labelledby="sizeGuideTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:20px;overflow:hidden;">
            <div class="modal-header">
                <h5 class="modal-title" id="sizeGuideTitle">Size guide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><img src="{{ asset('media/size.jpeg') }}" alt="Size guide" class="img-fluid"></div>
        </div>
    </div>
</div>

<!-- Full-screen gallery -->
<div class="modal fade tt-lightbox" id="ttLightbox" tabindex="-1" aria-label="Product images" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="modal-body d-flex align-items-center p-0">
                <div id="ttLightboxCarousel" class="carousel slide w-100" data-bs-ride="false">
                    <div class="carousel-inner">
                        @foreach($galleryUrls as $i => $url)
                        <div class="carousel-item {{ $i == 0 ? 'active' : '' }}"><img src="{{ asset($url) }}" alt="" loading="lazy"></div>
                        @endforeach
                    </div>
                    @if($galleryUrls->count() > 1)
                    <button class="tt-gallery-nav prev" type="button" data-bs-target="#ttLightboxCarousel" data-bs-slide="prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
                    <button class="tt-gallery-nav next" type="button" data-bs-target="#ttLightboxCarousel" data-bs-slide="next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    'use strict';
    var unitPrice = {{ $price }};
    var currency = @json(general()->currency);
    var currencyDecimals = {{ (int) general()->currency_decimal }};
    var currencyBefore = {{ general()->currency_position == 0 ? 'true' : 'false' }};
    var minSqft = 20;

    // same format as the PHP priceFullFormat() helper
    function money(v) {
        var n = Number(v).toLocaleString('en-US', { minimumFractionDigits: currencyDecimals, maximumFractionDigits: currencyDecimals });
        return currencyBefore ? currency + ' ' + n : n + ' ' + currency;
    }

    /* ---------- Gallery: thumbs sync, counter, hover zoom, lightbox ---------- */
    var $gallery = $('#ttGallery');
    $gallery.on('slid.bs.carousel', function (e) {
        $('.tt-thumb').removeClass('active').eq(e.to).addClass('active');
        $('#ttGalleryIndex').text(e.to + 1);
        var thumb = $('.tt-thumb').get(e.to);
        if (thumb && thumb.scrollIntoView) thumb.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
    });

    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        $(document).on('mousemove', '.tt-zoom', function (e) {
            var r = this.getBoundingClientRect();
            var x = ((e.clientX - r.left) / r.width) * 100;
            var y = ((e.clientY - r.top) / r.height) * 100;
            $(this).addClass('is-zooming').find('img').css('transform-origin', x + '% ' + y + '%');
        }).on('mouseleave', '.tt-zoom', function () {
            $(this).removeClass('is-zooming');
        });
    }

    function openLightbox() {
        var active = $gallery.find('.carousel-item.active').index();
        var lb = bootstrap.Carousel.getOrCreateInstance(document.getElementById('ttLightboxCarousel'));
        lb.to(Math.max(active, 0));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ttLightbox')).show();
    }
    $('#ttGalleryExpand').on('click', openLightbox);
    $(document).on('click', '.tt-zoom', function () { if (!window.matchMedia('(hover: hover)').matches) openLightbox(); });

    /* ---------- Mobile buy bar ---------- */
    if ($('.tt-buybar').length) $('body').addClass('tt-has-buybar');
});
</script>
@endpush
