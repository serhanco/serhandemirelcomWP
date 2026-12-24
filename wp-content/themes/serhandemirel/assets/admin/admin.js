/* Media picker for image and gallery fields. */
jQuery(function ($) {
	$(document).on('click', '.sdc-media__pick', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.sdc-media');
		var multiple = $box.data('multiple') === 1;
		var types = String($box.data('library') || 'image').split(',');
		var frame = wp.media({ multiple: multiple ? 'add' : false, library: { type: types.length > 1 ? types : types[0] } });

		frame.on('open', function () {
			var selection = frame.state().get('selection');
			String($box.find('input').val()).split(',').filter(Boolean).forEach(function (id) {
				selection.add(wp.media.attachment(id));
			});
		});

		frame.on('select', function () {
			var items = frame.state().get('selection').toJSON();
			$box.find('input').val(items.map(function (a) { return a.id; }).join(','));
			$box.find('.sdc-media__preview').html(items.map(function (a) {
				if (a.type === 'video') {
					return $('<span class="sdc-media__video"><span class="dashicons dashicons-video-alt3"></span></span>').attr('title', a.title).prop('outerHTML');
				}
				var size = (a.sizes && (a.sizes.thumbnail || a.sizes.medium)) || a;
				return $('<img alt="">').attr('src', size.url).prop('outerHTML');
			}).join(''));
		});

		frame.open();
	});

	$(document).on('click', '.sdc-media__clear', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.sdc-media');
		$box.find('input').val('');
		$box.find('.sdc-media__preview').empty();
	});
});
