{{-- Medicine search rows, on the new request and edit pages. Inside a form that also has <x-photo-upload id="images">. Optional: $lines (saved request lines). --}}
@php
	$chosen = is_array(old('medicines'))
		? collect(old('medicines'))
		: collect($lines ?? [])->map(fn ($line) => $line->only(['medicine_id', 'quantity', 'unit']));
	$chosenMedicines = \App\Models\Medicine::whereIn('id', $chosen->pluck('medicine_id')->filter())->get()->keyBy('id');
	$savedRows = $chosen->filter(fn ($row) => $chosenMedicines->has($row['medicine_id'] ?? null))->map(function ($row) use ($chosenMedicines) {
		$medicine = $chosenMedicines[$row['medicine_id']];

		return [
			'id' => $medicine->id,
			'name' => $medicine->name.($medicine->arabic ? ' - '.$medicine->arabic : ''),
			'dosage_form' => $medicine->dosage_form,
			'quantity' => $row['quantity'] ?? 1,
			'unit' => $row['unit'] ?? null,
		];
	})->values();
@endphp

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
	.select2-container--default .select2-selection--single {
		height: 42px;
		border: 1px solid #d1d5db;
		border-radius: 0.5rem;
	}
	.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 42px; padding-left: 12px; }
	.select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; }
</style>
@endpush

<!-- Medicines Selection -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
	<div class="flex items-center justify-between mb-4">
		<h3 class="text-lg font-semibold text-gray-800">
			{{ app()->getLocale() === 'ar' ? 'إدخال الأدوية يدويًا' : 'Add Medicines Manually' }}
		</h3>
		<button type="button" id="addMedicineBtn" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-teal-700 transition duration-200 text-sm font-medium">
			<i class="bi bi-plus-circle me-1"></i>
			{{ app()->getLocale() === 'ar' ? 'إضافة دواء' : 'Add Medicine' }}
		</button>
	</div>
	<p class="text-sm text-gray-600 mb-4">
		{{ app()->getLocale() === 'ar'
                    ? 'ابحث عن الأدوية بالاسم العربي أو الإنجليزي واخترها من القائمة'
                    : 'Search medicines by Arabic or English name and select from the list' }}
	</p>
	<div id="medicinesContainer" class="space-y-4">
		<!-- Medicine rows will be appended here -->
	</div>
</div>

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@php
	// Medicines are searched as the patient types (whole catalogue), not preloaded.
	$medicineSearchUrl = route('medicines.search');
	$unitLabels = app()->getLocale() === 'ar'
		? ['box' => 'علبة', 'strip' => 'شريط', 'tablet' => 'قرص', 'capsule' => 'كبسولة', 'bottle' => 'زجاجة', 'ml' => 'مل', 'drop' => 'نقطة', 'tube' => 'أنبوبة', 'gram' => 'جرام', 'piece' => 'قطعة', 'vial' => 'فيال', 'ampoule' => 'أمبول', 'spray' => 'بخاخ', 'pack' => 'عبوة']
		: (object) [];
	$placeholderSearch = app()->getLocale() === 'ar' ? 'ابحث واختر دواء' : 'Search and select a medicine';
	$labelMedicine = app()->getLocale() === 'ar' ? 'دواء' : 'Medicine';
	$selectMedicineText = app()->getLocale() === 'ar' ? 'اختر دواء' : 'Select a medicine';
	$addressMedicineAlert = app()->getLocale() === 'ar'
		? 'الرجاء اختيار عنوان والتأكد من إضافة دواء واحد على الأقل أو رفع صورة روشتة.'
		: 'Please select an address and ensure at least one medicine is added or upload a prescription image.';
	$qtyLabel = app()->getLocale() === 'ar' ? 'الكمية' : 'Quantity';
	$unitLabel = app()->getLocale() === 'ar' ? 'الوحدة' : 'Unit';
@endphp
<script>
	(function($){
		'use strict';
		const medicineSearchUrl = @json($medicineSearchUrl);
		const minChars = 2;
		const typeMoreText = @json(app()->getLocale() === 'ar' ? 'اكتب حرفين على الأقل (بالعربي أو الإنجليزي أو المادة الفعالة)' : 'Type at least 2 letters (English, Arabic or active ingredient)');
		const noResultsText = @json(app()->getLocale() === 'ar' ? 'لا توجد نتائج — يمكنك رفع صورة الروشتة بدلًا من ذلك' : 'No match — you can upload a photo of the prescription instead');
		const searchingText = @json(app()->getLocale() === 'ar' ? 'جارٍ البحث…' : 'Searching…');
		const placeholderSearch = @json($placeholderSearch);
		const labelMedicine = @json($labelMedicine);
		const removeLabel = @json(app()->getLocale() === 'ar' ? 'حذف' : 'Remove');
		const selectMedicineText = @json($selectMedicineText);
		const addressMedicineAlert = @json($addressMedicineAlert);
		const qtyLabel = @json($qtyLabel);
		const unitLabel = @json($unitLabel);

		// Most people order whole boxes, so "box" comes first; codes are stored, labels translated.
		const UNIT_LABELS = @json($unitLabels);
		function getUnitsForDosageForm(dosageForm) {
			if (!dosageForm) return ['box','pack','piece'];
			const f = (dosageForm || '').toLowerCase();
			if (f.includes('tablet') || f.includes('tab') || f.includes('قرص')) return ['box','strip','tablet'];
			if (f.includes('capsule') || f.includes('cap') || f.includes('كبسولة')) return ['box','strip','capsule'];
			if (f.includes('syrup') || f.includes('suspension') || f.includes('شراب')) return ['bottle','box'];
			if (f.includes('drop') || f.includes('قطرة')) return ['bottle','box'];
			if (f.includes('ointment') || f.includes('cream') || f.includes('مرهم') || f.includes('كريم')) return ['tube','box','piece'];
			if (f.includes('injection') || f.includes('vial') || f.includes('amp') || f.includes('ampoule')) return ['box','vial','ampoule'];
			if (f.includes('spray')) return ['bottle','box'];
			return ['box','pack','piece'];
		}

		function buildUnitOptions(units) {
			return units.map(u => $('<option>').val(u).text(UNIT_LABELS[u] || u)[0].outerHTML).join('');
		}

		function updateRowUnits($row, dosageForm) {
			const units = getUnitsForDosageForm(dosageForm);
			$row.find('.medicine-unit').html(buildUnitOptions(units));
		}

		let medCounter = 0;
		function addMedicineRow(saved) {
			medCounter++;
			const rowId = `med_${medCounter}`;
			const html = `
				<div class="medicine-item border border-gray-200 rounded-lg p-4" data-med-id="${rowId}">
					<div class="flex items-center justify-between mb-3">
						<span class="text-sm font-medium text-gray-700">${labelMedicine} ${medCounter}</span>
						<button type="button" aria-label="${removeLabel} ${labelMedicine} ${medCounter}" class="remove-med-btn w-11 h-11 -my-2 inline-flex items-center justify-center text-red-700 hover:text-red-900">
							<i class="bi bi-trash"></i>
						</button>
					</div>
					<div class="grid grid-cols-1 md:grid-cols-3 gap-3">
						<div class="md:col-span-2 min-w-0">
                <select aria-label="${labelMedicine} ${medCounter}" class="medicine-select w-full" name="medicines[${medCounter - 1}][medicine_id]">
								<option value="">${selectMedicineText}</option>
							</select>
						</div>
						<div class="grid grid-cols-1 sm:grid-cols-2 gap-2 md:col-span-1 mt-2 md:mt-0">
							<div>
								<label for="${rowId}_qty" class="block text-xs text-gray-600 mb-1">${qtyLabel}</label>
								<input id="${rowId}_qty" type="number" min="1" value="1" name="medicines[${medCounter - 1}][quantity]" class="medicine-qty w-full px-3 py-2 border border-gray-300 rounded-lg">
							</div>
							<div>
								<label for="${rowId}_unit" class="block text-xs text-gray-600 mb-1">${unitLabel}</label>
								<select id="${rowId}_unit" name="medicines[${medCounter - 1}][unit]" class="medicine-unit w-full px-3 py-2 border border-gray-300 rounded-lg">
									${buildUnitOptions(['box','pack','piece'])}
								</select>
							</div>
						</div>
					</div>
				</div>
			`;
			$('#medicinesContainer').append(html);
			const $select = $(`.medicine-item[data-med-id="${rowId}"] .medicine-select`);
			const $row = $(`.medicine-item[data-med-id="${rowId}"]`);
			$select.select2({
				placeholder: placeholderSearch,
				allowClear: true,
				width: '100%',
				minimumInputLength: minChars,
				templateSelection: (m) => $('<span dir="auto"></span>').text(m.text),
				language: {
					inputTooShort: () => typeMoreText,
					noResults: () => noResultsText,
					searching: () => searchingText,
				},
				ajax: {
					url: medicineSearchUrl,
					delay: 250,
					data: (params) => ({ search: params.term, page: params.page || 1 }),
					processResults: (res) => ({
						results: (res.data || []).map(m => ({
							id: m.id,
							text: `${m.text || ''}${m.arabic ? ' - ' + m.arabic : ''}`,
							dosage_form: m.dosage_form || '',
							price: m.price,
						})),
						pagination: { more: !!res.next_page_url },
					}),
				},
				// Show the guide price under each name so the patient picks the right pack.
				templateResult: (m) => {
					if (!m.id) return m.text;
					const $el = $('<div class="py-0.5"></div>');
					$el.append($('<div class="text-sm" dir="auto"></div>').text(m.text));
					const meta = [m.dosage_form, m.price ? `${Number(m.price).toFixed(2)} ${@json(app()->getLocale() === 'ar' ? 'ج.م' : 'EGP')}` : ''].filter(Boolean).join(' · ');
					if (meta) $el.append($('<div class="text-xs opacity-70"></div>').text(meta));
					return $el;
				},
			});
			$select.on('select2:select', function (e) {
				updateRowUnits($row, e.params.data.dosage_form || '');
			});
			if (saved) {
				$select.append(new Option(saved.name, saved.id, true, true)).trigger('change');
				const units = getUnitsForDosageForm(saved.dosage_form);
				if (saved.unit && !units.includes(saved.unit)) units.unshift(saved.unit);
				$row.find('.medicine-unit').html(buildUnitOptions(units)).val(saved.unit || units[0]);
				$row.find('.medicine-qty').val(saved.quantity);
			}
		}
		$(document).on('click','#addMedicineBtn', () => addMedicineRow());
		$(document).on('click','.remove-med-btn', function(){ $(this).closest('.medicine-item').remove(); });
		// What is already chosen, or one empty row (empty rows are ignored on submit server-side).
		const savedRows = @json($savedRows);
		savedRows.length ? savedRows.forEach(addMedicineRow) : addMedicineRow();

		// Basic submit validation: need address and (at least one medicine or an image)
		$('#medicinesContainer').closest('form').on('submit', function(e){
			const hasAddress = $('#client_address_id').length ? !!$('#client_address_id').val() : true;
			const selectedMeds = $('.medicine-select').filter(function(){ return $(this).val(); }).length;
			const hasImages = $('#images')[0]?.files.length > 0 || $('input[name="remove_images[]"]:not(:checked)').length > 0;
			if (!hasAddress || (selectedMeds === 0 && !hasImages)) {
				e.preventDefault();
				alert(addressMedicineAlert);
				return false;
			}
			// ensure quantities are valid if medicines selected
			let validQty = true;
			$('.medicine-select').each(function(idx){
				if ($(this).val()) {
					const qty = $(this).closest('.medicine-item').find('.medicine-qty').val();
					if (!qty || parseInt(qty) <= 0) {
						validQty = false;
					}
				}
			});
			if (!validQty) {
				e.preventDefault();
				alert('{{ app()->getLocale() === 'ar' ? 'الرجاء إدخال كمية صالحة لكل دواء.' : 'Please enter a valid quantity for each selected medicine.' }}');
				return false;
			}
		});
	})(jQuery);
</script>
@endpush
