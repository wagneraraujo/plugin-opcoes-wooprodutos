document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('wcco-fields-container');
    const addFieldBtn = document.getElementById('wcco-add-field');
    const jsonInput = document.getElementById('wc_cat_options_fields_json');

    if (!container || !jsonInput) return;

    let fields = [];
    try {
        fields = JSON.parse(jsonInput.value || '[]');
    } catch (e) {
        fields = [];
    }

    function render() {
        container.innerHTML = '';
        fields.forEach((field, index) => {
            const fieldEl = document.createElement('div');
            fieldEl.className = 'wcco-field-wrapper';
            fieldEl.innerHTML = `
                <div class="wcco-field-header">
                    <h4>Campo: <span class="wcco-field-title-display">${field.title || 'Sem Título'}</span></h4>
                    <button type="button" class="button button-link-delete wcco-remove-field" data-index="${index}">Remover</button>
                    <button type="button" class="button wcco-toggle-field" data-index="${index}">↓</button>
                </div>
                <div class="wcco-field-body">
                    <div class="wcco-row">
                        <label>Título / Rótulo</label>
                        <input type="text" class="wcco-field-title" data-index="${index}" value="${field.title || ''}" placeholder="Ex: Tamanho da Cama">
                    </div>
                    <div class="wcco-row wcco-col-2">
                        <div>
                            <label>Tipo</label>
                            <select class="wcco-field-type" data-index="${index}">
                                <option value="select" ${field.type === 'select' ? 'selected' : ''}>Dropdown (Select)</option>
                                <option value="radio" ${field.type === 'radio' ? 'selected' : ''}>Botões de Rádio</option>
                                <option value="image_swatch" ${field.type === 'image_swatch' ? 'selected' : ''}>Imagens / Cores (Swatches)</option>
                            </select>
                        </div>
                        <div>
                            <label><input type="checkbox" class="wcco-field-required" data-index="${index}" ${field.required ? 'checked' : ''}> Obrigatório</label>
                        </div>
                    </div>
                    
                    <div class="wcco-options-container">
                        <h5>Opções de Escolha</h5>
                        <div class="wcco-options-list" data-field-index="${index}"></div>
                        <button type="button" class="button wcco-add-option" data-field-index="${index}">+ Adicionar Opção</button>
                    </div>
                </div>
            `;
            container.appendChild(fieldEl);

            const optionsList = fieldEl.querySelector('.wcco-options-list');
            const options = field.options || [];
            options.forEach((opt, optIndex) => {
                const optEl = document.createElement('div');
                optEl.className = 'wcco-option-item';
                optEl.innerHTML = `
                    <div class="wcco-opt-drag">≡</div>
                    <div class="wcco-opt-col">
                        <input type="text" class="wcco-opt-label" data-findex="${index}" data-oindex="${optIndex}" value="${opt.label || ''}" placeholder="Rótulo (ex: Casal)">
                    </div>
                    <div class="wcco-opt-col wcco-opt-price-col">
                        <input type="number" step="0.01" class="wcco-opt-price" data-findex="${index}" data-oindex="${optIndex}" value="${opt.price || ''}" placeholder="+ Preço (€)">
                    </div>
                    <div class="wcco-opt-col wcco-opt-image-col" style="${field.type === 'image_swatch' ? '' : 'display:none;'}">
                        <input type="hidden" class="wcco-opt-image" data-findex="${index}" data-oindex="${optIndex}" value="${opt.image || ''}">
                        <div class="wcco-image-preview" data-findex="${index}" data-oindex="${optIndex}" style="background-image: url(${opt.image || ''})">
                            ${!opt.image ? 'IMG' : ''}
                        </div>
                    </div>
                    <div class="wcco-opt-actions">
                        <button type="button" class="button wcco-remove-option" data-findex="${index}" data-oindex="${optIndex}">X</button>
                    </div>
                `;
                optionsList.appendChild(optEl);
            });
        });

        jsonInput.value = JSON.stringify(fields);
        bindEvents();
    }

    function updateJSON() {
        jsonInput.value = JSON.stringify(fields);
    }

    function bindEvents() {
        // Field Updates
        document.querySelectorAll('.wcco-field-title').forEach(el => {
            el.addEventListener('input', (e) => {
                const i = e.target.dataset.index;
                fields[i].title = e.target.value;
                e.target.closest('.wcco-field-wrapper').querySelector('.wcco-field-title-display').textContent = e.target.value || 'Sem Título';
                updateJSON();
            });
        });

        document.querySelectorAll('.wcco-field-type').forEach(el => {
            el.addEventListener('change', (e) => {
                const i = e.target.dataset.index;
                fields[i].type = e.target.value;
                updateJSON();
                render(); // Re-render to show/hide image cols
            });
        });

        document.querySelectorAll('.wcco-field-required').forEach(el => {
            el.addEventListener('change', (e) => {
                const i = e.target.dataset.index;
                fields[i].required = e.target.checked;
                updateJSON();
            });
        });

        // Add/Remove Field
        document.querySelectorAll('.wcco-remove-field').forEach(el => {
            el.addEventListener('click', (e) => {
                if (confirm('Tem certeza?')) {
                    fields.splice(e.target.dataset.index, 1);
                    render();
                }
            });
        });

        document.querySelectorAll('.wcco-toggle-field').forEach(el => {
            el.addEventListener('click', (e) => {
                const body = e.target.closest('.wcco-field-wrapper').querySelector('.wcco-field-body');
                body.style.display = body.style.display === 'none' ? 'block' : 'none';
                e.target.textContent = body.style.display === 'none' ? '↑' : '↓';
            });
        });

        // Option Updates
        document.querySelectorAll('.wcco-opt-label').forEach(el => {
            el.addEventListener('input', (e) => {
                fields[e.target.dataset.findex].options[e.target.dataset.oindex].label = e.target.value;
                updateJSON();
            });
        });

        document.querySelectorAll('.wcco-opt-price').forEach(el => {
            el.addEventListener('input', (e) => {
                fields[e.target.dataset.findex].options[e.target.dataset.oindex].price = e.target.value;
                updateJSON();
            });
        });

        // Add/Remove Option
        document.querySelectorAll('.wcco-add-option').forEach(el => {
            el.addEventListener('click', (e) => {
                const fIndex = e.target.dataset.fieldIndex;
                if (!fields[fIndex].options) fields[fIndex].options = [];
                fields[fIndex].options.push({ label: '', price: '', image: '' });
                updateJSON();
                render();
            });
        });

        document.querySelectorAll('.wcco-remove-option').forEach(el => {
            el.addEventListener('click', (e) => {
                const btn = e.target;
                fields[btn.dataset.findex].options.splice(btn.dataset.oindex, 1);
                updateJSON();
                render();
            });
        });

        // Image Uploader
        document.querySelectorAll('.wcco-image-preview').forEach(el => {
            el.addEventListener('click', (e) => {
                const preview = e.target;
                const fIndex = preview.dataset.findex;
                const oIndex = preview.dataset.oindex;

                let file_frame = wp.media.frames.file_frame = wp.media({
                    title: 'Selecionar Imagem',
                    button: { text: 'Usar esta imagem' },
                    multiple: false
                });

                file_frame.on('select', function () {
                    let attachment = file_frame.state().get('selection').first().toJSON();
                    fields[fIndex].options[oIndex].image = attachment.url;
                    updateJSON();
                    render();
                });

                file_frame.open();
            });
        });
    }

    addFieldBtn.addEventListener('click', () => {
        fields.push({
            title: '',
            type: 'select',
            required: false,
            options: []
        });
        updateJSON();
        render();
    });

    render();
});
