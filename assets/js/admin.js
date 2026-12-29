/* Native WordPress media library; no direct jQuery dependency. */
(() => {
  'use strict';
  document.querySelectorAll('.clv-admin .clv-media').forEach((container) => {
    const input = container.querySelector('input[type="hidden"]');
    const preview = container.querySelector('.clv-media-preview');
    let frame;
    container.querySelector('.clv-media-select').addEventListener('click', () => {
      if (!frame) {
        frame = wp.media({
          title: container.dataset.kind === 'cover' ? 'Imagem principal' : 'Galeria do produto',
          button: { text: 'Usar imagens' },
          library: { type: 'image' },
          multiple: container.dataset.kind === 'gallery',
        });
        frame.on('open', () => {
          const selection = frame.state().get('selection');
          selection.reset();
          input.value.split(',').filter(Boolean).forEach((id) => selection.add(wp.media.attachment(Number(id))));
        });
        frame.on('select', () => {
          const attachments = frame.state().get('selection').toJSON();
          input.value = attachments.map((attachment) => attachment.id).join(',');
          input.dispatchEvent(new Event('change', { bubbles: true }));
          preview.replaceChildren();
          attachments.forEach((attachment) => {
            const image = document.createElement('img');
            image.src = attachment.sizes?.thumbnail?.url || attachment.url;
            image.alt = attachment.alt || '';
            preview.append(image);
          });
        });
      }
      frame.open();
    });
    container.querySelector('.clv-media-clear').addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('change', { bubbles: true }));
      preview.replaceChildren();
    });
  });
})();
