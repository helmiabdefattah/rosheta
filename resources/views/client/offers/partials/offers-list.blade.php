@php
    $isAr = app()->getLocale() === 'ar';
    $cur = $isAr ? 'ج.م' : 'EGP';
@endphp
@if($offersByRequest->count() > 0)
    <div class="space-y-6">
        @foreach($offersByRequest as $item)
            @php
                $request = $item['request'];
                $offers = $item['offers'];
                $isLabRequest = in_array($request->type, ['test', 'radiology'], true);
                $asked = $isLabRequest ? 0 : (int) $request->lines_count;
                // The cheapest open offer that has everything is flagged, to make comparing easy.
                $pendingOffers = collect($offers)->where('status', 'pending');
                $bestOfferId = $pendingOffers->count() > 1
                    ? $pendingOffers->filter(fn ($o) => $o->lines->count() >= $asked)->sortBy(fn ($o) => (float) $o->total_price)->first()?->id : null;
            @endphp

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 md:p-6">
                <!-- Request Header -->
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-3">
                    <h3 class="text-lg font-semibold text-slate-900">{{ $isAr ? 'طلب' : 'Request' }} #{{ $request->id }}</h3>
                    <span class="text-sm text-gray-700">{{ ['test' => $isAr ? 'تحاليل طبية' : 'Medical Tests', 'radiology' => $isAr ? 'أشعة' : 'Radiology'][$request->type] ?? ($isAr ? 'أدوية' : 'Medicines') }}</span>
                    <span class="text-xs text-gray-500">{{ $request->created_at->format('Y-m-d H:i') }}</span>
                    <span class="status-badge status-{{ $request->status }} ms-auto">
                        {{ $request->status === 'pending' ? ($isAr ? 'اختر عرضًا' : 'Choose an offer') : $request->status_label }}
                    </span>
                </div>

                <!-- Offers List -->
                <div class="space-y-4">
                    @foreach($offers as $offer)
                        @php
                            $provider = $offer->laboratory_id ? $offer->laboratory : $offer->pharmacy;
                            $count = $offer->lines->count();
                        @endphp
                        <div class="offer-card border border-gray-200 rounded-lg p-4" data-type="{{ $request->type }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="font-semibold text-slate-900"><bdi>{{ $provider->name ?? ($isAr ? 'عرض' : 'Offer').' #'.$offer->id }}</bdi></h4>
                                    @if(! $offer->laboratory_id && ! $offer->pharmacy_id)
                                        <p class="text-xs text-gray-600">{{ $isAr ? 'يظهر الاسم ورقم الهاتف بعد قبول العرض' : 'Name and phone appear after you accept' }}</p>
                                    @endif
                                </div>
                                <p class="shrink-0 whitespace-nowrap text-end text-teal-800"><span class="text-xl font-bold">{{ number_format($offer->total_price ?? 0, 2) }}</span> <span class="text-xs">{{ $cur }}</span></p>
                            </div>

                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-gray-700">
                                @if($offer->id === $bestOfferId)
                                    <span class="px-2 py-0.5 font-bold text-white bg-emerald-700 rounded-full"><i class="bi bi-award" aria-hidden="true"></i> {{ $isAr ? 'أقل سعر' : 'Lowest price' }}</span>
                                @endif
                                @if($offer->status !== 'pending')
                                    <span class="status-badge status-{{ $offer->status }}">{{ $offer->status_label }}</span>
                                @endif
                                @if($offer->vendor_status)
                                    <span>({{ ucfirst(str_replace('_', ' ', $offer->vendor_status)) }})</span>
                                @endif
                                @if($offer->pharmacy?->reviews_count)
                                    <span><span class="text-amber-600" aria-hidden="true">★</span> {{ number_format((float) $offer->pharmacy->reviews_avg_rating, 1) }} ({{ $offer->pharmacy->reviews_count }} {{ $isAr ? 'تقييم' : 'reviews' }})</span>
                                @endif
                                @if($offer->delivery_minutes)
                                    <span><i class="bi bi-clock" aria-hidden="true"></i> {{ \App\Models\Offer::deliveryTimes()[$offer->delivery_minutes] ?? $offer->delivery_minutes }}</span>
                                @endif
                                @if($request->client_address_id)
                                    @if($isLabRequest && is_null($offer->visit_price))
                                        <span>{{ $isAr ? 'المعمل لا يوفّر زيارة منزلية' : 'Home visit not available' }}</span>
                                    @elseif($isLabRequest)
                                        <span><i class="bi bi-house" aria-hidden="true"></i> {{ $offer->visit_price == 0 ? ($isAr ? 'زيارة منزلية مجانية' : 'Free home visit') : ($isAr ? 'زيارة منزلية: ' : 'Home visit: ').number_format($offer->visit_price, 2).' '.$cur }}</span>
                                    @else
                                        <span><i class="bi bi-truck" aria-hidden="true"></i> {{ (float) $offer->visit_price > 0 ? ($isAr ? 'شامل التوصيل ' : 'Includes delivery ').number_format($offer->visit_price, 2).' '.$cur : ($isAr ? 'توصيل مجاني' : 'Free delivery') }}</span>
                                    @endif
                                @endif
                                @if($provider?->phone)
                                    <a href="tel:{{ $provider->phone }}" class="inline-flex items-center gap-1 text-xs underline"><i class="bi bi-telephone" aria-hidden="true"></i> <bdi>{{ $provider->phone }}</bdi></a>
                                @endif
                                @if($request->insuranceCompany)
                                    <span>{{ $isAr ? 'التأمين:' : 'Insurance:' }} {{ $isAr ? ($request->insuranceCompany->name_ar ?? $request->insuranceCompany->name) : $request->insuranceCompany->name }}{{ $offer->insurance_supported ? ($isAr ? ' (مدعوم)' : ' (supported)') : '' }}</span>
                                @endif
                            </div>
                            @if($offer->note)
                                <p class="mt-2 rounded-lg bg-blue-50 p-2 text-sm text-blue-900"><i class="bi bi-chat-left-text" aria-hidden="true"></i> <bdi>{{ $offer->note }}</bdi></p>
                            @endif

                            @if($count)
                                <details class="mt-1" data-offer="{{ $offer->id }}">
                                    {{-- A cheaper offer may simply leave something out: say so before the patient opens it. --}}
                                    <summary class="flex items-center gap-2 min-h-[2.75rem] cursor-pointer text-sm font-medium text-slate-700">
                                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                                        {{ $isAr ? 'الأصناف' : 'Items' }} ({{ $count }})
                                        @if($count < $asked)
                                            <span class="font-semibold text-amber-800">{{ $isAr ? "ناقص: طلبت {$asked}" : "Incomplete: you asked for {$asked}" }}</span>
                                        @endif
                                        @if($offer->lines->contains(fn ($line) => filled($line->conflicts)))
                                            <span class="font-semibold text-red-700">⚠ {{ $isAr ? 'اقرأ التنبيه' : 'Read the warning' }}</span>
                                        @endif
                                    </summary>
                                    <ul class="space-y-1 p-3 bg-gray-50 rounded-lg text-sm text-gray-700">
                                        @foreach($offer->lines as $line)
                                            <li class="flex items-start justify-between gap-3">
                                                @if(in_array($line->item_type, ['test', 'radiology'], true))
                                                    <span class="min-w-0"><bdi>{{ $line->medicalTest->test_name_en ?? '—' }}</bdi>@if($line->medicalTest?->test_name_ar) ({{ $line->medicalTest->test_name_ar }})@endif</span>
                                                    <span class="shrink-0 font-medium">{{ number_format($line->price ?? 0, 2) }} {{ $cur }}</span>
                                                @else
                                                    <span class="min-w-0"><bdi>{{ $line->medicine->name ?? '—' }}</bdi>@include('partials.medicine-directions')</span>
                                                    <span class="shrink-0 text-end whitespace-nowrap">
                                                        <span class="text-xs text-gray-600">{{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }} × {{ number_format($line->price ?? 0, 2) }}</span>
                                                        <span class="block font-medium text-gray-800">{{ number_format(($line->price ?? 0) * max(1, (int) $line->quantity), 2) }} {{ $cur }}</span>
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                            @php
                                $existingReview = \App\Models\Review::where('offer_id', $offer->id)
                                    ->where('client_id', auth('client')->id())
                                    ->first();
                            @endphp
                            @if($existingReview)

                                {{-- Existing Review --}}
                                <div class="pt-3 mt-3 border-t border-gray-200 bg-gray-50 rounded-lg p-3">
                                    <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-gray-700">
                {{ app()->getLocale() === 'ar' ? 'تقييمك:' : 'Your Review:' }}
            </span>

                                        <div class="flex items-center gap-1 text-yellow-400 text-lg">
                                            @for($i = 1; $i <= 5; $i++)
                                                <span>{{ $i <= $existingReview->rating ? '★' : '☆' }}</span>
                                            @endfor
                                        </div>
                                    </div>

                                    @if($existingReview->comment)
                                        <p class="text-sm text-gray-600">
                                            {{ $existingReview->comment }}
                                        </p>
                                    @else
                                        <p class="text-sm text-gray-400 italic">
                                            {{ app()->getLocale() === 'ar' ? 'لا يوجد تعليق' : 'No comment provided' }}
                                        </p>
                                    @endif
                                </div>

                            @else

                                {{-- Review Form --}}
                                @if(in_array($offer->request_type, ['test','radiology']) && $offer->vendor_status === 'test_completed')
                                    <div class="pt-3 mt-3 border-t border-gray-200">
                                        <form action="{{ route('client.reviews.store') }}" method="POST" class="flex flex-col gap-3">
                                            @csrf

                                            <input type="hidden" name="model_type" value="laboratory">
                                            <input type="hidden" name="model_id" value="{{ $offer->laboratory_id }}">
                                            <input type="hidden" name="offer_id" value="{{ $offer->id }}">

                                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                                                <div class="flex flex-col md:flex-row md:items-center gap-2">
                        <span class="text-sm text-gray-700">
                            {{ app()->getLocale() === 'ar' ? 'تقييم الخدمة:' : 'Rate service:' }}
                        </span>

                                                    <div class="star-rating">
                                                        @for($i = 5; $i >= 1; $i--)
                                                            <input
                                                                type="radio"
                                                                id="star{{ $i }}-{{ $offer->id }}"
                                                                name="rating"
                                                                value="{{ $i }}"
                                                                {{ $i == 1 ? 'checked' : '' }}
                                                            >
                                                            <label for="star{{ $i }}-{{ $offer->id }}">★</label>
                                                        @endfor
                                                    </div>
                                                </div>

                                                <button type="submit" class="w-full md:w-auto px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">
                                                    {{ app()->getLocale() === 'ar' ? 'إرسال التقييم' : 'Submit Review' }}
                                                </button>
                                            </div>

                                            <textarea
                                                name="comment"
                                                rows="2"
                                                class="w-full border border-gray-300 rounded-lg p-2 text-sm"
                                                placeholder="{{ app()->getLocale() === 'ar' ? 'اترك تعليقاً (اختياري)' : 'Leave a comment (optional)' }}"
                                            ></textarea>
                                        </form>
                                    </div>
                                @endif

                            @endif

                            <!-- Offer Actions -->
                            @if($offer->status === 'pending')
                                <div class="flex items-center gap-2 mt-2">
                                    <form action="{{ route('client.offers.accept', $offer) }}" method="POST" class="flex-1" onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من قبول هذا العرض؟' : 'Are you sure you want to accept this offer?' }}');">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="w-full min-h-[2.75rem] px-4 bg-green-700 text-white rounded-lg hover:bg-green-800 text-sm font-semibold">
                                            <i class="bi bi-check-circle me-1"></i>
                                            {{ app()->getLocale() === 'ar' ? 'قبول العرض' : 'Accept Offer' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('client.offers.reject', $offer) }}" method="POST" onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من رفض هذا العرض؟' : 'Are you sure you want to reject this offer?' }}');">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="min-h-[2.75rem] px-4 rounded-lg text-red-700 hover:bg-red-50 text-sm font-medium">
                                            {{ $isAr ? 'رفض' : 'Reject' }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-12 text-center">
        <i class="bi bi-inbox text-gray-400 text-6xl mb-4"></i>
        <h3 class="text-xl font-semibold text-gray-700 mb-2">
            {{ app()->getLocale() === 'ar' ? 'لا توجد عروض' : 'No Offers' }}
        </h3>
        <p class="text-gray-500">
            {{ app()->getLocale() === 'ar'
                ? 'لم تتلق أي عروض على طلباتك بعد.'
                : 'You haven\'t received any offers on your requests yet.' }}
        </p>
    </div>
@endif


@push('styles')
    <style>
        .star-rating {
            display: inline-flex;
            direction: ltr;
        }
        .star-rating input[type="radio"] {
            display: none;
        }
        .star-rating label {
            cursor: pointer;
            font-size: 1.25rem;
            color: #cbd5e1; /* slate-300 */
            margin-inline: 2px;
        }
        .star-rating input[type="radio"]:checked ~ label {
            color: #fbbf24; /* amber-400 */
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #facc15; /* amber-300 */
        }
    </style>
@endpush

@push('scripts')
    <script>
        // Optional: ensure correct star fill on load when radios are preselected
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.star-rating').forEach(function(group) {
                const radios = group.querySelectorAll('input[type="radio"]');
                radios.forEach(function(radio) {
                    radio.addEventListener('change', function() {
                        // No-op, CSS sibling selector handles color
                    });
                });
            });
        });
    </script>
@endpush
