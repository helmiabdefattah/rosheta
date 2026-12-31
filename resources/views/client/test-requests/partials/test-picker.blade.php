{{-- Test or scan rows, on the new request and edit pages. Inside a form that also has <x-photo-upload id="images">. Expects: $type. Optional: $items, $lines (saved request lines). --}}
@php
    $isTest = $type === 'test';
    $savedTests = is_array(old('tests')) ? collect(old('tests'))->pluck('test_id') : collect($lines ?? [])->pluck('medical_test_id');
    $savedTests = $savedTests->filter()->map(fn ($id) => (int) $id)->values();
    $items ??= \App\Models\MedicalTest::where(fn ($q) => $q->where('type', $type)->orWhereIn('id', $savedTests))
        ->orderBy('test_name_en')->get(['id', 'test_name_en', 'test_name_ar']);
@endphp

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single {
        height: 42px;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px;
        padding-left: 12px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
    }
</style>
@endpush

<!-- Medical Tests Selection -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800">
            {{ app()->getLocale() === 'ar'
                ? ($isTest ? 'إدخال التحاليل يدويًا' : 'إدخال الأشعة يدويًا')
                : ($isTest ? 'Add Tests Manually' : 'Add Radiology Manually') }}
        </h3>

        <button
            type="button"
            id="addTestBtn"
            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200 text-sm font-medium"
        >
            <i class="bi bi-plus-circle me-1"></i>
            {{ app()->getLocale() === 'ar'
                ? ($isTest ? 'إضافة فحص' : 'إضافة أشعة')
                : ($isTest ? 'Add Test' : 'Add Radiology') }}
        </button>
    </div>
    <p class="text-sm text-gray-600 mb-4">
        {{ app()->getLocale() === 'ar'
            ? 'ابحث عن التحاليل بالاسم الإنجليزي أو العربي واخترها من القائمة'
            : 'Search for tests by English or Arabic name and select from the list' }}
    </p>
    <div id="testsContainer" class="space-y-4">
        <!-- Tests will be added here dynamically -->
    </div>
</div>

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (function($) {
        'use strict';

        const medicalTests = @json($items);
        const savedTests = @json($savedTests);
        const requestType = '{{ $type }}';
        const isArabic = {{ app()->getLocale() === 'ar' ? 'true' : 'false' }};
        const $form = $('#testsContainer').closest('form');
        let testCounter = 0;

        // Photos already on the request count, unless they are marked for removal.
        const hasContent = () => $('.test-select').filter(function () { return $(this).val(); }).length > 0
            || $('#images')[0].files.length > 0
            || $('input[name="remove_images[]"]:not(:checked)').length > 0;

        $(document).ready(function() {
            // Add test selection field
            function addTestRow(savedId) {
                testCounter++;
                const testId = `test_${testCounter}`;
                const testNumber = testCounter;
                const testLabel = isArabic
                    ? (requestType === 'test' ? 'فحص' : 'أشعة')
                    : (requestType === 'test' ? 'Test' : 'Radiology');
                const selectPlaceholder = isArabic
                    ? (requestType === 'test' ? 'اختر فحصًا' : 'اختر أشعة')
                    : (requestType === 'test' ? 'Select a test' : 'Select radiology');

                const searchPlaceholder = isArabic
                    ? (requestType === 'test' ? 'ابحث واختر فحصًا' : 'ابحث واختر أشعة')
                    : (requestType === 'test' ? 'Search and select a test' : 'Search and select radiology');

                const noResults = isArabic ? 'لا توجد نتائج' : 'No results found';

                const testHtml = `
                    <div class="test-item border border-gray-200 rounded-lg p-4 mb-4" data-test-id="${testId}">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-sm font-medium text-gray-700">
                                ${testLabel} ${testNumber}
                            </span>
                            <button type="button" aria-label="${isArabic ? 'حذف' : 'Remove'} ${testLabel} ${testNumber}" class="remove-test-btn w-11 h-11 -my-2 inline-flex items-center justify-center text-red-600 hover:text-red-800">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        <select aria-label="${testLabel} ${testNumber}" class="test-select w-full" name="tests[${testNumber - 1}][test_id]" required>
                            <option value="">${selectPlaceholder}</option>
                        </select>
                    </div>
                `;
                $('#testsContainer').append(testHtml);

                // Initialize Select2 for the new select
                const $select = $(`.test-item[data-test-id="${testId}"] .test-select`);
                $select.select2({
                    data: medicalTests.map(item => ({
                        id: item.id,
                        text: `${item.test_name_en || ''}${item.test_name_ar ? ' - ' + item.test_name_ar : ''}`
                    })),
                    placeholder: searchPlaceholder,
                    allowClear: true,
                    width: '100%'
                });
                if (savedId) $select.val(savedId).trigger('change');
            }
            $('#addTestBtn').on('click', () => addTestRow());
            savedTests.forEach((id) => addTestRow(id));

            // Remove test field
            $(document).on('click', '.remove-test-btn', function() {
                $(this).closest('.test-item').remove();
            });

            $form.on('submit', function(e) {
                if (!hasContent()) {
                    e.preventDefault();
                    alert(isArabic
                        ? 'الرجاء إضافة فحوصات طبية أو رفع صور الروشتة'
                        : 'Please add medical tests or upload prescription images'
                    );
                }
            });
        });
    })(jQuery);
</script>
@endpush
