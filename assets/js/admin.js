/**
 * EPK admin JS — repeater rows, photo gallery selector, single-attachment uploaders,
 * and live character counters for bios.
 */
(function ($) {
	'use strict';

	$(function () {

		/* ------------------------------------------------------------------
		 * REPEATERS
		 * Each .epk-repeater carries:
		 *   - data-name      : meta key (also hidden input name)
		 *   - data-columns   : JSON column definitions
		 * The hidden .epk-repeater-data field carries JSON-encoded rows.
		 * On every mutation we re-serialize that hidden field.
		 * ---------------------------------------------------------------- */

		function renderRepeater($repeater) {
			var columns = $repeater.data('columns') || [];
			var raw = $repeater.find('.epk-repeater-data').val();
			var rows = [];
			try {
				rows = raw ? JSON.parse(raw) : [];
			} catch (e) {
				rows = [];
			}
			if (!Array.isArray(rows)) rows = [];

			var $body = $repeater.find('.epk-repeater-body').empty();

			rows.forEach(function (row, idx) {
				var $tr = $('<tr>').attr('data-index', idx);
				columns.forEach(function (col) {
					var val = (row && row[col.key] != null) ? row[col.key] : '';
					var $td = $('<td>');
					var $input;
					if (col.type === 'textarea') {
						$input = $('<textarea rows="2" class="widefat">').val(val);
					} else if (col.type === 'select' && col.options) {
						$input = $('<select class="widefat">');
						$.each(col.options, function (optVal, optLabel) {
							var $opt = $('<option>').val(optVal).text(optLabel);
							if (optVal === val) $opt.prop('selected', true);
							$input.append($opt);
						});
					} else {
						$input = $('<input class="widefat">').attr('type', col.type || 'text').val(val);
					}
					$input.attr('data-key', col.key);
					$td.append($input);
					$tr.append($td);
				});
				var $remove = $('<button type="button" class="button-link epk-repeater-remove" aria-label="Remove">&times;</button>');
				$tr.append($('<td class="epk-repeater-actions">').append($remove));
				$body.append($tr);
			});
		}

		function serializeRepeater($repeater) {
			var columns = $repeater.data('columns') || [];
			var rows = [];
			$repeater.find('.epk-repeater-body > tr').each(function () {
				var row = {};
				columns.forEach(function (col) {
					var $field = $(this).find('[data-key="' + col.key + '"]');
					row[col.key] = $field.val() || '';
				}.bind(this));
				rows.push(row);
			});
			$repeater.find('.epk-repeater-data').val(JSON.stringify(rows));
		}

		// Initial render.
		$('.epk-repeater').each(function () {
			renderRepeater($(this));
		});

		// Add row.
		$(document).on('click', '.epk-repeater-add', function () {
			var $repeater = $(this).closest('.epk-repeater');
			var raw = $repeater.find('.epk-repeater-data').val();
			var rows = [];
			try { rows = raw ? JSON.parse(raw) : []; } catch (e) { rows = []; }
			if (!Array.isArray(rows)) rows = [];
			var columns = $repeater.data('columns') || [];
			var blank = {};
			columns.forEach(function (c) { blank[c.key] = ''; });
			rows.push(blank);
			$repeater.find('.epk-repeater-data').val(JSON.stringify(rows));
			renderRepeater($repeater);
		});

		// Remove row.
		$(document).on('click', '.epk-repeater-remove', function () {
			var $repeater = $(this).closest('.epk-repeater');
			var idx = parseInt($(this).closest('tr').attr('data-index'), 10);
			var raw = $repeater.find('.epk-repeater-data').val();
			var rows = [];
			try { rows = raw ? JSON.parse(raw) : []; } catch (e) { rows = []; }
			rows.splice(idx, 1);
			$repeater.find('.epk-repeater-data').val(JSON.stringify(rows));
			renderRepeater($repeater);
		});

		// Sync on field edit.
		$(document).on('input change', '.epk-repeater-body [data-key]', function () {
			var $repeater = $(this).closest('.epk-repeater');
			serializeRepeater($repeater);
		});

		/* ------------------------------------------------------------------
		 * PHOTO GALLERY SELECTOR (media library, multi-select)
		 * ---------------------------------------------------------------- */

		var photoFrame = null;
		$('#epk_photo_add').on('click', function (e) {
			e.preventDefault();
			if (photoFrame) {
				photoFrame.open();
				return;
			}
			photoFrame = wp.media({
				title: (window.wpEpkAdmin && window.wpEpkAdmin.mediaTitle) || 'Select Photos',
				button: { text: (window.wpEpkAdmin && window.wpEpkAdmin.mediaButton) || 'Use Selected' },
				library: { type: 'image' },
				multiple: 'add'
			});
			photoFrame.on('select', function () {
				var selection = photoFrame.state().get('selection');
				var ids = [];
				var $preview = $('#epk_photo_preview').empty();
				selection.each(function (att) {
					var data = att.toJSON();
					ids.push(data.id);
					var thumb = (data.sizes && data.sizes.thumbnail) ? data.sizes.thumbnail.url : data.url;
					$preview.append(
						$('<div class="epk-photo-item">').attr('data-id', data.id)
							.append($('<img class="epk-photo-thumb">').attr('src', thumb))
							.append($('<button type="button" class="epk-photo-remove" aria-label="Remove">&times;</button>'))
					);
				});
				$('#epk_photo_ids').val(ids.join(','));
				syncPhotoCredits();
			});
			// Pre-select existing photos.
			photoFrame.on('open', function () {
				var existing = ($('#epk_photo_ids').val() || '').split(',').filter(Boolean);
				var selection = photoFrame.state().get('selection');
				existing.forEach(function (id) {
					var att = wp.media.attachment(id);
					att.fetch();
					selection.add(att ? [att] : []);
				});
			});
			photoFrame.open();
		});

		// Remove a single photo from the preview grid.
		$(document).on('click', '.epk-photo-remove', function () {
			var id = $(this).closest('.epk-photo-item').attr('data-id');
			$(this).closest('.epk-photo-item').remove();
			var current = ($('#epk_photo_ids').val() || '').split(',').filter(Boolean);
			$('#epk_photo_ids').val(current.filter(function (i) { return i !== id; }).join(','));
			syncPhotoCredits();
		});

		// Clear all photos.
		$('#epk_photo_clear').on('click', function () {
			$('#epk_photo_preview').empty();
			$('#epk_photo_ids').val('');
			syncPhotoCredits();
		});

		function readCredits() {
			var raw = $('#epk_photo_credits_data').val();
			var credits = {};
			try { credits = raw ? JSON.parse(raw) : {}; } catch (e) { credits = {}; }
			if (!credits || typeof credits !== 'object' || Array.isArray(credits)) credits = {};
			return credits;
		}

		function syncPhotoCredits() {
			var ids = ($('#epk_photo_ids').val() || '').split(',').filter(Boolean);
			var credits = readCredits();
			$('#epk_photo_credits .epk-photo-credit').each(function () {
				credits[$(this).data('id')] = $(this).val() || '';
			});
			var $wrap = $('#epk_photo_credits');
			$wrap.find('.epk-photo-credit-row').remove();
			var next = {};
			ids.forEach(function (id) {
				next[id] = credits[id] || '';
				var $row = $('<p class="epk-photo-credit-row">').attr('data-id', id);
				$row.append($('<label>').attr('for', 'epk_photo_credit_' + id).text('Credit for photo #' + id));
				$row.append($('<input type="text" class="widefat epk-photo-credit">').attr({ id: 'epk_photo_credit_' + id, 'data-id': id }).val(next[id]));
				$wrap.append($row);
			});
			$('#epk_photo_credits_data').val(JSON.stringify(next));
		}

		$(document).on('input', '.epk-photo-credit', function () {
			var credits = readCredits();
			credits[$(this).data('id')] = $(this).val() || '';
			$('#epk_photo_credits_data').val(JSON.stringify(credits));
		});

		/* ------------------------------------------------------------------
		 * SINGLE-ATTACHMENT UPLOADERS (stage plot, tech rider)
		 * ---------------------------------------------------------------- */

		$(document).on('click', '.epk-attachment-add', function (e) {
			e.preventDefault();
			var $wrap = $(this).closest('.epk-single-attachment');
			var typeAttr = $wrap.data('type') || '';
			var libraryArgs = {};
			if (typeAttr.indexOf('image') === 0) {
				libraryArgs.type = 'image';
			}
			var frame = wp.media({
				title: (window.wpEpkAdmin && window.wpEpkAdmin.singleTitle) || 'Select File',
				button: { text: (window.wpEpkAdmin && window.wpEpkAdmin.mediaButton) || 'Use Selected' },
				library: libraryArgs,
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				$wrap.find('.epk-attachment-id').val(att.id);
				var $prev = $wrap.find('.epk-attachment-preview').empty();
				if (att.type === 'image') {
					var src = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
					$prev.append($('<img>').attr('src', src).css('max-width', '200px'));
				} else {
					$prev.append($('<a>').attr({ href: att.url, target: '_blank' }).text(att.filename || att.url));
				}
				$wrap.find('.epk-attachment-remove').prop('disabled', false);
			});
			frame.open();
		});

		$(document).on('click', '.epk-attachment-remove', function () {
			var $wrap = $(this).closest('.epk-single-attachment');
			$wrap.find('.epk-attachment-id').val('');
			$wrap.find('.epk-attachment-preview').empty();
			$(this).prop('disabled', true);
		});

		/* ------------------------------------------------------------------
		 * BIO CHARACTER COUNTERS
		 * ---------------------------------------------------------------- */

		function updateCounter($el) {
			var target = $el.data('target');
			if (!target) return;
			$('#' + target).text(String($el.val().length));
		}
		$('.epk-counter').each(function () { updateCounter($(this)); }).on('input', function () { updateCounter($(this)); });
	});
})(jQuery);
