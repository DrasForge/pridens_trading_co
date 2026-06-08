/**
 * Advanced Card Designer
 * Features: Gradients, Image Backgrounds, Borders, Shadows, and Patterns
 */

class CardDesigner {
    constructor() {
        this.previewSide = 'front';
        this.theme = {
            bgType: 'gradient',
            bgColor: '#6366f1',
            bgGradient: {
                colors: ['#6366f1', '#8b5cf6'],
                angle: 135
            },
            bgImage: '',
            bgImageFront: '',
            bgImageBack: '',
            txtColor: '#ffffff',
            namePos: { x: 10, y: 30 },
            nameSize: 16,
            barcodePos: { x: 10, y: 50 },
            barcodeScale: 100,
            subTypePos: { x: 10, y: 70 },
            subTypeSize: 14,
            idPos: { x: 10, y: 85 },
            idSize: 12,
            pattern: 'none',
            patternOpacity: 15,
            borderRadius: 20,
            borderWidth: 0,
            borderColor: '#ffffff',
            shadowBlur: 20,
            shadowColor: '#000000'
        };

        this.init();
    }

    init() {
        this.createModal();
        this.bindEvents();
    }

    createModal() {
        const modalHtml = `
        <div class="designer-modal hidden" id="cardDesignerModal">
            <div class="designer-content">
                <div class="designer-header">
                    <h2 class="designer-title">Advanced Card Designer</h2>
                    <button class="btn-designer btn-designer-cancel" id="closeDesigner">Close</button>
                </div>
                <div class="designer-body">
                    <div class="designer-sidebar">
                        
                        <div class="design-section">
                            <span class="design-section-title">Background Style</span>
                            <div class="toggle-group" id="bgTypeToggle">
                                <div class="toggle-option" data-type="solid">Solid</div>
                                <div class="toggle-option active" data-type="gradient">Gradient</div>
                                <div class="toggle-option" data-type="image">Image</div>
                            </div>
                            
                            <div id="solidControls" class="hidden">
                                <div class="control-row">
                                    <label class="control-label">Fill Color</label>
                                    <div class="input-group">
                                        <div class="color-input-wrapper">
                                            <input type="color" id="bgColorInput" value="#6366f1">
                                        </div>
                                        <input type="text" id="bgColorText" class="text-input" value="#6366F1">
                                    </div>
                                </div>
                            </div>

                            <div id="gradientControls" class="">
                                <div class="control-row">
                                    <label class="control-label">Start Color</label>
                                    <div class="input-group">
                                        <div class="color-input-wrapper">
                                            <input type="color" id="gradStartInput" value="#6366f1">
                                        </div>
                                        <input type="text" id="gradStartText" class="text-input" value="#6366F1">
                                    </div>
                                </div>
                                <div class="control-row">
                                    <label class="control-label">End Color</label>
                                    <div class="input-group">
                                        <div class="color-input-wrapper">
                                            <input type="color" id="gradEndInput" value="#8b5cf6">
                                        </div>
                                        <input type="text" id="gradEndText" class="text-input" value="#8B5CF6">
                                    </div>
                                </div>
                                <div class="control-row">
                                    <label class="control-label">Angle: <span id="gradAngleVal">135°</span></label>
                                    <input type="range" id="gradAngleInput" class="range-input" min="0" max="315" step="45" value="135">
                                </div>
                            </div>

                            <div id="imageControls" class="hidden">
                                <div class="control-row">
                                    <label class="control-label">Upload Front Background</label>
                                    <div class="upload-box" id="uploadFrontTrigger">
                                        <ion-icon name="cloud-upload-outline"></ion-icon>
                                        <span>Click to upload front image</span>
                                        <input type="file" id="bgImageFrontInput" accept="image/*" class="hidden">
                                    </div>
                                    <div id="uploadFrontStatus" style="font-size: 11px; margin-top: 8px; color: var(--text-dim);"></div>
                                    <div id="imgThumbFront" class="img-thumb hidden"></div>
                                </div>
                                <div class="control-row" style="margin-top: 15px;">
                                    <label class="control-label">Upload Back Background</label>
                                    <div class="upload-box" id="uploadBackTrigger">
                                        <ion-icon name="cloud-upload-outline"></ion-icon>
                                        <span>Click to upload back image</span>
                                        <input type="file" id="bgImageBackInput" accept="image/*" class="hidden">
                                    </div>
                                    <div id="uploadBackStatus" style="font-size: 11px; margin-top: 8px; color: var(--text-dim);"></div>
                                    <div id="imgThumbBack" class="img-thumb hidden"></div>
                                </div>
                                <div class="control-row" style="margin-top: 15px;">
                                    <button id="togglePreviewSideBtn" class="btn-primary" style="width:100%; padding: 8px; border-radius: 8px;">Preview Back Side</button>
                                </div>
                            </div>
                        </div>

                        <div class="design-section">
                            <span class="design-section-title">Visual Overlay</span>
                            <div class="control-row">
                                <label class="control-label">Background Pattern</label>
                                <select id="patternInput" class="select-input">
                                    <option value="none">None</option>
                                    <option value="waves">Waves</option>
                                    <option value="geometric">Geometric</option>
                                    <option value="dots">Polka Dots</option>
                                    <option value="stripes">Stripes</option>
                                    <option value="diagonal">Diagonal Lines</option>
                                    <option value="stars">Star Field</option>
                                </select>
                            </div>
                            <div class="control-row">
                                <label class="control-label">Pattern Opacity: <span id="patternOpacityVal">15%</span></label>
                                <input type="range" id="patternOpacityInput" class="range-input" min="0" max="50" value="15">
                            </div>
                        </div>

                        <div class="design-section">
                            <span class="design-section-title">Typography</span>
                            <div class="control-row">
                                <label class="control-label">Front Text Color</label>
                                <div class="input-group">
                                    <div class="color-input-wrapper">
                                        <input type="color" id="txtColorInput" value="#ffffff">
                                    </div>
                                    <input type="text" id="txtColorText" class="text-input" value="#FFFFFF">
                                </div>
                            </div>
                        </div>

                        <div class="design-section">
                            <span class="design-section-title">Back Card Elements</span>
                            <div class="control-row">
                                <label class="control-label">Back Text Color</label>
                                <div class="input-group">
                                    <div class="color-input-wrapper">
                                        <input type="color" id="txtColorBackInput" value="#ffffff">
                                    </div>
                                    <input type="text" id="txtColorBackText" class="text-input" value="#FFFFFF">
                                </div>
                            </div>
                            <div class="control-row">
                                <label class="control-label">Full Name Position (X, Y %)</label>
                                <div style="display:flex; gap: 10px;">
                                    <input type="range" id="namePosX" class="range-input" min="0" max="100" value="10">
                                    <input type="range" id="namePosY" class="range-input" min="0" max="100" value="30">
                                </div>
                            </div>
                            <div class="control-row">
                                <label class="control-label">Full Name Font Size: <span id="nameSizeVal">16px</span></label>
                                <input type="range" id="nameSizeInput" class="range-input" min="10" max="30" value="16">
                            </div>
                            <div class="control-row">
                                <label class="control-label">Barcode Position (X, Y %)</label>
                                <div style="display:flex; gap: 10px;">
                                    <input type="range" id="barcodePosX" class="range-input" min="0" max="100" value="50">
                                    <input type="range" id="barcodePosY" class="range-input" min="0" max="100" value="60">
                                </div>
                            </div>
                            <div class="control-row">
                                <label class="control-label">Barcode Scale: <span id="barcodeScaleVal">100%</span></label>
                                <input type="range" id="barcodeScaleInput" class="range-input" min="50" max="200" value="100">
                            </div>
                            <div class="control-row">
                                <label class="control-label">Sub Type Position (X, Y %)</label>
                                <div style="display:flex; gap: 10px;">
                                    <input type="range" id="subTypePosX" class="range-input" min="0" max="100" value="10">
                                    <input type="range" id="subTypePosY" class="range-input" min="0" max="100" value="70">
                                </div>
                            </div>
                            <div class="control-row">
                                <label class="control-label">Sub Type Font Size: <span id="subTypeSizeVal">14px</span></label>
                                <input type="range" id="subTypeSizeInput" class="range-input" min="10" max="30" value="14">
                            </div>
                            <div class="control-row">
                                <label class="control-label">Account ID Position (X, Y %)</label>
                                <div style="display:flex; gap: 10px;">
                                    <input type="range" id="idPosX" class="range-input" min="0" max="100" value="10">
                                    <input type="range" id="idPosY" class="range-input" min="0" max="100" value="85">
                                </div>
                            </div>
                            <div class="control-row">
                                <label class="control-label">Account ID Font Size: <span id="idSizeVal">12px</span></label>
                                <input type="range" id="idSizeInput" class="range-input" min="8" max="24" value="12">
                            </div>
                        </div>

                        <div class="design-section">
                            <span class="design-section-title">Borders & Shape</span>
                            <div class="control-row">
                                <label class="control-label">Corner Radius: <span id="radiusVal">20px</span></label>
                                <input type="range" id="radiusInput" class="range-input" min="0" max="40" value="20">
                            </div>
                            <div class="control-row">
                                <label class="control-label">Border Width: <span id="borderWidthVal">0px</span></label>
                                <input type="range" id="borderWidthInput" class="range-input" min="0" max="10" value="0">
                            </div>
                        </div>

                        <div class="design-section">
                            <span class="design-section-title">Effects</span>
                            <div class="control-row">
                                <label class="control-label">Shadow Intensity: <span id="shadowVal">20px</span></label>
                                <input type="range" id="shadowInput" class="range-input" min="0" max="50" value="20">
                            </div>
                            <div class="control-row">
                                <label class="control-label">Shadow Color</label>
                                <div class="input-group">
                                    <div class="color-input-wrapper">
                                        <input type="color" id="shadowColorInput" value="#000000">
                                    </div>
                                    <input type="text" id="shadowColorText" class="text-input" value="#000000">
                                </div>
                            </div>
                        </div>

                    </div>
                    
                    <div class="designer-preview-pane">
                        <span class="design-section-title">Real-time Preview</span>
                        <div class="preview-container">
                            <div class="card-canvas" id="designerPreview">
                                <div class="card-pattern-layer" id="designerPattern"></div>
                                <div class="card-content-layer" id="previewContentLayer">
                                    <div id="previewFrontElements">
                                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                                            <span style="font-weight:700; letter-spacing:1px; font-size:18px;">Pridens.</span>
                                            <span id="previewPlanBadge" style="background:rgba(255,255,255,0.2); padding:4px 10px; border-radius:6px; font-size:10px; font-weight:700;">PREMIUM</span>
                                        </div>
                                        <div>
                                            <div style="font-size:10px; opacity:0.8; font-weight:600;">TOTAL POINTS</div>
                                            <div style="font-size:28px; font-weight:800;">25,000</div>
                                        </div>
                                        <div style="border-top:1px solid rgba(255,255,255,0.1); padding-top:10px; display:flex; justify-content:space-between; align-items:flex-end;">
                                            <div>
                                                <div style="font-family:monospace; font-weight:600; font-size:12px;">PR-1004291</div>
                                                <div style="font-size:10px; opacity:0.9;">JOHN DOE</div>
                                            </div>
                                            <div style="font-size:10px; font-weight:600;">EXP 05/36</div>
                                        </div>
                                    </div>
                                    <div id="previewBackElements" class="hidden" style="width:100%; height:100%; display:flex; flex-direction:column; padding: 15px 20px;">
                                        <div style="display:flex; justify-content:space-between; align-items:center;">
                                            <span style="font-weight:700; letter-spacing:1px; font-size:12px;">Pridens.</span>
                                            <div id="previewBackSubType" style="font-family:sans-serif; font-weight:bold;">PREMIUM</div>
                                        </div>
                                        <div style="flex:1; display:flex; flex-direction:column; justify-content:center;">
                                            <div style="display:flex; justify-content:space-between; align-items:flex-end;">
                                                <div>
                                                    <div id="previewBackName" style="font-family:sans-serif; font-weight:bold; text-transform:uppercase;">JOHN DOE</div>
                                                    <div id="previewBackId" style="font-family:sans-serif;">PR-1004291</div>
                                                </div>
                                                <div style="background:#fff; padding:4px; text-align:center; border-radius:2px;">
                                                    <div id="previewBackBarcode" style="width:80px; height:20px; background:repeating-linear-gradient(90deg, #000, #000 2px, #fff 2px, #fff 4px);"></div>
                                                </div>
                                            </div>
                                            <div style="height:20px; background:#FFF; width:100%; margin-top:10px;"></div>
                                            <div style="font-size:6px; font-weight:bold; margin-top:2px;">SIGNATURE</div>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:5px;">
                                            <span style="font-size:8px;">(+63) 992-264-0428</span>
                                            <span style="font-size:8px;">www.pridens-exclusive.com</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="designer-footer">
                    <button class="btn-designer btn-designer-cancel" id="cancelDesigner">Cancel</button>
                    <button class="btn-designer btn-designer-save" id="saveDesign">Save Plan Design</button>
                </div>
            </div>
        </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }

    bindEvents() {
        const modal = document.getElementById('cardDesignerModal');
        const closeBtns = [document.getElementById('closeDesigner'), document.getElementById('cancelDesigner')];
        
        closeBtns.forEach(btn => btn.addEventListener('click', () => modal.classList.add('hidden')));

        // Toggle Type Logic
        const toggles = document.querySelectorAll('#bgTypeToggle .toggle-option');
        toggles.forEach(opt => {
            opt.addEventListener('click', () => {
                toggles.forEach(t => t.classList.remove('active'));
                opt.classList.add('active');
                this.theme.bgType = opt.dataset.type;
                this.syncUI();
                this.updatePreview();
            });
        });

        // Upload Trigger
        document.getElementById('uploadFrontTrigger').addEventListener('click', () => {
            document.getElementById('bgImageFrontInput').click();
        });
        document.getElementById('uploadBackTrigger').addEventListener('click', () => {
            document.getElementById('bgImageBackInput').click();
        });

        document.getElementById('bgImageFrontInput').addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                this.uploadImage(e.target.files[0], 'front');
            }
        });
        document.getElementById('bgImageBackInput').addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                this.uploadImage(e.target.files[0], 'back');
            }
        });

        document.getElementById('togglePreviewSideBtn').addEventListener('click', () => {
            this.previewSide = this.previewSide === 'front' ? 'back' : 'front';
            document.getElementById('togglePreviewSideBtn').textContent = this.previewSide === 'front' ? 'Preview Back Side' : 'Preview Front Side';
            this.updatePreview();
        });

        // Inputs
        const inputs = [
            'bgColorInput', 'gradStartInput', 'gradEndInput', 'txtColorInput',
            'gradAngleInput', 'radiusInput', 'borderWidthInput', 'shadowInput',
            'patternInput', 'patternOpacityInput', 'shadowColorInput',
            'txtColorBackInput', 'namePosX', 'namePosY', 'nameSizeInput', 
            'barcodePosX', 'barcodePosY', 'barcodeScaleInput', 
            'subTypePosX', 'subTypePosY', 'subTypeSizeInput',
            'idPosX', 'idPosY', 'idSizeInput'
        ];

        inputs.forEach(id => {
            document.getElementById(id).addEventListener('input', (e) => {
                this.handleInputChange(id, e.target.value);
            });
        });

        // Save
        document.getElementById('saveDesign').addEventListener('click', () => this.saveTheme());
    }

    async uploadImage(file, side) {
        const isFront = side === 'front';
        const status = document.getElementById(isFront ? 'uploadFrontStatus' : 'uploadBackStatus');
        const thumb = document.getElementById(isFront ? 'imgThumbFront' : 'imgThumbBack');
        
        status.textContent = 'Uploading...';
        status.style.color = '#3b82f6';

        const formData = new FormData();
        formData.append('background_image', file);

        try {
            const response = await fetch('../admin_API/upload_card_bg.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                if (isFront) {
                    this.theme.bgImageFront = data.url;
                } else {
                    this.theme.bgImageBack = data.url;
                }
                
                status.textContent = 'Upload successful!';
                status.style.color = '#10b981';
                
                const previewPath = '../' + data.url;
                thumb.style.backgroundImage = `url("${previewPath}")`; // Use relative path with quotes
                thumb.classList.remove('hidden');
                
                if (this.previewSide === side) {
                    this.updatePreview(previewPath); // Pass relative path for preview
                }
            } else {
                status.textContent = data.message || 'Upload failed.';
                status.style.color = '#ef4444';
            }
        } catch (e) {
            status.textContent = 'Error connecting to server.';
            status.style.color = '#ef4444';
        }
    }

    handleInputChange(id, value) {
        switch (id) {
            case 'bgColorInput':
                this.theme.bgColor = value;
                document.getElementById('bgColorText').value = value.toUpperCase();
                break;
            case 'gradStartInput':
                this.theme.bgGradient.colors[0] = value;
                document.getElementById('gradStartText').value = value.toUpperCase();
                break;
            case 'gradEndInput':
                this.theme.bgGradient.colors[1] = value;
                document.getElementById('gradEndText').value = value.toUpperCase();
                break;
            case 'txtColorInput':
                this.theme.txtColor = value;
                document.getElementById('txtColorText').value = value.toUpperCase();
                break;
            case 'txtColorBackInput':
                this.theme.txtColorBack = value;
                document.getElementById('txtColorBackText').value = value.toUpperCase();
                break;
            case 'namePosX':
                if(!this.theme.namePos) this.theme.namePos = {x: 10, y: 30};
                this.theme.namePos.x = parseInt(value);
                break;
            case 'namePosY':
                if(!this.theme.namePos) this.theme.namePos = {x: 10, y: 30};
                this.theme.namePos.y = parseInt(value);
                break;
            case 'nameSizeInput':
                this.theme.nameSize = parseInt(value);
                document.getElementById('nameSizeVal').textContent = value + 'px';
                break;
            case 'barcodePosX':
                if(!this.theme.barcodePos) this.theme.barcodePos = {x: 10, y: 50};
                this.theme.barcodePos.x = parseInt(value);
                break;
            case 'barcodePosY':
                if(!this.theme.barcodePos) this.theme.barcodePos = {x: 10, y: 50};
                this.theme.barcodePos.y = parseInt(value);
                break;
            case 'barcodeScaleInput':
                this.theme.barcodeScale = parseInt(value);
                document.getElementById('barcodeScaleVal').textContent = value + '%';
                break;
            case 'subTypePosX':
                if(!this.theme.subTypePos) this.theme.subTypePos = {x: 10, y: 70};
                this.theme.subTypePos.x = parseInt(value);
                break;
            case 'subTypePosY':
                if(!this.theme.subTypePos) this.theme.subTypePos = {x: 10, y: 70};
                this.theme.subTypePos.y = parseInt(value);
                break;
            case 'subTypeSizeInput':
                this.theme.subTypeSize = parseInt(value);
                document.getElementById('subTypeSizeVal').textContent = value + 'px';
                break;
            case 'idPosX':
                if(!this.theme.idPos) this.theme.idPos = {x: 10, y: 85};
                this.theme.idPos.x = parseInt(value);
                break;
            case 'idPosY':
                if(!this.theme.idPos) this.theme.idPos = {x: 10, y: 85};
                this.theme.idPos.y = parseInt(value);
                break;
            case 'idSizeInput':
                this.theme.idSize = parseInt(value);
                document.getElementById('idSizeVal').textContent = value + 'px';
                break;
            case 'gradAngleInput':
                this.theme.bgGradient.angle = parseInt(value);
                document.getElementById('gradAngleVal').textContent = value + '°';
                break;
            case 'radiusInput':
                this.theme.borderRadius = parseInt(value);
                document.getElementById('radiusVal').textContent = value + 'px';
                break;
            case 'borderWidthInput':
                this.theme.borderWidth = parseInt(value);
                document.getElementById('borderWidthVal').textContent = value + 'px';
                break;
            case 'shadowInput':
                this.theme.shadowBlur = parseInt(value);
                document.getElementById('shadowVal').textContent = value + 'px';
                break;
            case 'shadowColorInput':
                this.theme.shadowColor = value;
                document.getElementById('shadowColorText').value = value.toUpperCase();
                break;
            case 'patternInput':
                this.theme.pattern = value;
                break;
            case 'patternOpacityInput':
                this.theme.patternOpacity = parseInt(value);
                document.getElementById('patternOpacityVal').textContent = value + '%';
                break;
        }
        this.updatePreview();
    }

    updatePreview(overrideUrl = null) {
        const preview = document.getElementById('designerPreview');
        const patternLayer = document.getElementById('designerPattern');
        const badge = document.getElementById('previewPlanBadge');

        // Background
        if (this.theme.bgType === 'solid') {
            preview.style.background = this.theme.bgColor;
            preview.style.backgroundImage = 'none';
        } else if (this.theme.bgType === 'gradient') {
            preview.style.background = `linear-gradient(${this.theme.bgGradient.angle}deg, ${this.theme.bgGradient.colors[0]}, ${this.theme.bgGradient.colors[1]})`;
            preview.style.backgroundImage = `linear-gradient(${this.theme.bgGradient.angle}deg, ${this.theme.bgGradient.colors[0]}, ${this.theme.bgGradient.colors[1]})`;
        } else if (this.theme.bgType === 'image') {
            let imageSource = this.previewSide === 'back' ? (this.theme.bgImageBack || this.theme.bgImage) : (this.theme.bgImageFront || this.theme.bgImage);
            const resolvedUrl = overrideUrl || (imageSource ? (imageSource.startsWith('http') ? imageSource : '../' + imageSource) : '');
            if (resolvedUrl) {
                preview.style.backgroundImage = `url("${resolvedUrl}")`;
                preview.style.backgroundSize = 'cover';
                preview.style.backgroundPosition = 'center';
            } else {
                preview.style.background = '#e5e7eb';
                preview.style.backgroundImage = 'none';
            }
        }

        // Patterns
        let patternStyle = 'none';
        const opacity = (this.theme.patternOpacity || 15) / 100;
        switch (this.theme.pattern) {
            case 'waves':
                patternStyle = `url("data:image/svg+xml,%3Csvg width='100%25' height='100%25' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 120 Q 150 80 300 120 T 900 120' fill='none' stroke='white' stroke-width='2' opacity='${opacity}'/%3E%3C/svg%3E")`;
                break;
            case 'geometric':
                patternStyle = `repeating-linear-gradient(45deg, rgba(255,255,255,${opacity}) 0px, rgba(255,255,255,${opacity}) 2px, transparent 2px, transparent 10px)`;
                break;
            case 'dots':
                patternStyle = `radial-gradient(rgba(255,255,255,${opacity}) 1px, transparent 1px)`;
                break;
            case 'stripes':
                patternStyle = `repeating-linear-gradient(135deg, rgba(255,255,255,${opacity}) 0px, rgba(255,255,255,${opacity}) 8px, transparent 8px, transparent 16px)`;
                break;
            case 'diagonal':
                patternStyle = `linear-gradient(135deg, rgba(255,255,255,${opacity}) 25%, transparent 25%, transparent 50%, rgba(255,255,255,${opacity}) 50%, rgba(255,255,255,${opacity}) 75%, transparent 75%, transparent 100%)`;
                break;
            case 'stars':
                patternStyle = `radial-gradient(circle at 15% 20%, rgba(255,255,255,${opacity}) 1px, transparent 1px), radial-gradient(circle at 80% 30%, rgba(255,255,255,${opacity}) 1px, transparent 1px), radial-gradient(circle at 40% 80%, rgba(255,255,255,${opacity}) 1px, transparent 1px)`;
                break;
        }
        patternLayer.style.backgroundImage = patternStyle;
        patternLayer.style.backgroundSize = this.theme.pattern === 'dots' ? '20px 20px' : (this.theme.pattern === 'stars' ? '100% 100%' : 'auto');

        // Colors
        preview.style.color = this.theme.txtColor;
        badge.style.background = 'rgba(255,255,255,0.2)';
        badge.style.color = this.theme.txtColor;

        // Shape
        preview.style.borderRadius = this.theme.borderRadius + 'px';
        patternLayer.style.borderRadius = this.theme.borderRadius + 'px';
        preview.style.border = `${this.theme.borderWidth}px solid ${this.theme.txtColor}44`;

        // Shadow
        if (this.theme.shadowBlur > 0) {
            const shadowColor = this.theme.shadowColor || '#000000';
            preview.style.boxShadow = `0 10px ${this.theme.shadowBlur}px ${shadowColor}66`;
        } else {
            preview.style.boxShadow = 'none';
        }

        // Front vs Back Elements
        const frontEls = document.getElementById('previewFrontElements');
        const backEls = document.getElementById('previewBackElements');
        if(frontEls && backEls) {
            if (this.previewSide === 'front') {
                frontEls.classList.remove('hidden');
                backEls.classList.add('hidden');
                preview.style.color = this.theme.txtColor || '#ffffff';
                badge.style.color = this.theme.txtColor || '#ffffff';
                badge.style.borderColor = this.theme.txtColor || '#ffffff';
            } else {
                frontEls.classList.add('hidden');
                backEls.classList.remove('hidden');
                preview.style.color = this.theme.txtColorBack || '#ffffff';
                
                // Instead of absolute positioning, we match the mobile app's fixed flexbox layout
                const backName = document.getElementById('previewBackName');
                const backBarcode = document.getElementById('previewBackBarcode');
                const backSubType = document.getElementById('previewBackSubType');
                const backId = document.getElementById('previewBackId');
                
                // Clear absolute styles and reset to static
                if(backName) {
                    backName.style.position = 'static';
                    backName.style.transform = 'none';
                    backName.style.fontSize = (this.theme.nameSize || 16) + 'px';
                    backName.style.color = this.theme.txtColorBack || '#ffffff';
                }
                if(backBarcode) {
                    backBarcode.style.position = 'static';
                    backBarcode.style.transform = `scale(${(this.theme.barcodeScale || 100) / 100})`;
                    backBarcode.style.transformOrigin = "right center";
                }
                if(backSubType) {
                    backSubType.style.position = 'static';
                    backSubType.style.transform = 'none';
                    backSubType.style.fontSize = (this.theme.subTypeSize || 14) + 'px';
                    backSubType.style.color = this.theme.txtColorBack || '#ffffff';
                    backSubType.textContent = (document.getElementById('previewPlanBadge').textContent || 'PREMIUM');
                }
                if(backId) {
                    backId.style.position = 'static';
                    backId.style.transform = 'none';
                    backId.style.fontSize = (this.theme.idSize || 12) + 'px';
                    backId.style.color = this.theme.txtColorBack || '#ffffff';
                }
            }
        }
    }

    open(planId, existingTheme, planName) {
        this.currentPlanId = planId;
        this.previewSide = 'front';
        document.getElementById('togglePreviewSideBtn').textContent = 'Preview Back Side';
        if (existingTheme) {
            this.theme = { ...this.theme, ...existingTheme };
        }
        
        this.syncUI();
        
        document.getElementById('previewPlanBadge').textContent = (planName || 'PLAN').toUpperCase();
        document.getElementById('cardDesignerModal').classList.remove('hidden');
        this.updatePreview();
    }

    syncUI() {
        const controls = {
            solid: document.getElementById('solidControls'),
            gradient: document.getElementById('gradientControls'),
            image: document.getElementById('imageControls')
        };

        // Show/Hide sections
        Object.keys(controls).forEach(key => {
            if (controls[key]) {
                controls[key].classList.toggle('hidden', key !== this.theme.bgType);
            }
        });

        // Set toggle active state
        document.querySelectorAll('#bgTypeToggle .toggle-option').forEach(opt => {
            opt.classList.toggle('active', opt.dataset.type === this.theme.bgType);
        });

        // Values
        document.getElementById('bgColorInput').value = this.theme.bgColor || '#6366f1';
        document.getElementById('bgColorText').value = (this.theme.bgColor || '#6366f1').toUpperCase();
        
        document.getElementById('gradStartInput').value = (this.theme.bgGradient && this.theme.bgGradient.colors) ? this.theme.bgGradient.colors[0] : '#6366f1';
        document.getElementById('gradEndInput').value = (this.theme.bgGradient && this.theme.bgGradient.colors) ? this.theme.bgGradient.colors[1] : '#8b5cf6';
        
        document.getElementById('txtColorInput').value = this.theme.txtColor || '#ffffff';
        document.getElementById('txtColorText').value = (this.theme.txtColor || '#ffffff').toUpperCase();

        document.getElementById('txtColorBackInput').value = this.theme.txtColorBack || '#ffffff';
        document.getElementById('txtColorBackText').value = (this.theme.txtColorBack || '#ffffff').toUpperCase();

        const np = this.theme.namePos || {x: 10, y: 30};
        document.getElementById('namePosX').value = np.x;
        document.getElementById('namePosY').value = np.y;
        
        document.getElementById('nameSizeInput').value = this.theme.nameSize || 16;
        document.getElementById('nameSizeVal').textContent = (this.theme.nameSize || 16) + 'px';

        const bp = this.theme.barcodePos || {x: 10, y: 50};
        document.getElementById('barcodePosX').value = bp.x;
        document.getElementById('barcodePosY').value = bp.y;

        document.getElementById('barcodeScaleInput').value = this.theme.barcodeScale || 100;
        document.getElementById('barcodeScaleVal').textContent = (this.theme.barcodeScale || 100) + '%';

        const sp = this.theme.subTypePos || {x: 10, y: 70};
        document.getElementById('subTypePosX').value = sp.x;
        document.getElementById('subTypePosY').value = sp.y;

        document.getElementById('subTypeSizeInput').value = this.theme.subTypeSize || 14;
        document.getElementById('subTypeSizeVal').textContent = (this.theme.subTypeSize || 14) + 'px';

        const ip = this.theme.idPos || {x: 10, y: 85};
        document.getElementById('idPosX').value = ip.x;
        document.getElementById('idPosY').value = ip.y;

        document.getElementById('idSizeInput').value = this.theme.idSize || 12;
        document.getElementById('idSizeVal').textContent = (this.theme.idSize || 12) + 'px';

        document.getElementById('gradAngleInput').value = (this.theme.bgGradient) ? this.theme.bgGradient.angle : 135;
        document.getElementById('gradAngleVal').textContent = ((this.theme.bgGradient) ? this.theme.bgGradient.angle : 135) + '°';

        document.getElementById('radiusInput').value = this.theme.borderRadius || 20;
        document.getElementById('radiusVal').textContent = (this.theme.borderRadius || 20) + 'px';

        document.getElementById('borderWidthInput').value = this.theme.borderWidth || 0;
        document.getElementById('borderWidthVal').textContent = (this.theme.borderWidth || 0) + 'px';

        document.getElementById('shadowInput').value = this.theme.shadowBlur || 20;
        document.getElementById('shadowVal').textContent = (this.theme.shadowBlur || 20) + 'px';

        document.getElementById('shadowColorInput').value = this.theme.shadowColor || '#000000';
        document.getElementById('shadowColorText').value = (this.theme.shadowColor || '#000000').toUpperCase();

        document.getElementById('patternInput').value = this.theme.pattern || 'none';
        document.getElementById('patternOpacityInput').value = this.theme.patternOpacity || 15;
        document.getElementById('patternOpacityVal').textContent = (this.theme.patternOpacity || 15) + '%';

        // Image Thumbs
        const thumbFront = document.getElementById('imgThumbFront');
        const imgFront = this.theme.bgImageFront || this.theme.bgImage;
        if (imgFront) {
            const thumbUrl = imgFront.startsWith('http') ? imgFront : '../' + imgFront;
            thumbFront.style.backgroundImage = `url("${thumbUrl}")`;
            thumbFront.classList.remove('hidden');
        } else {
            thumbFront.classList.add('hidden');
        }

        const thumbBack = document.getElementById('imgThumbBack');
        const imgBack = this.theme.bgImageBack || this.theme.bgImage;
        if (imgBack) {
            const thumbUrl = imgBack.startsWith('http') ? imgBack : '../' + imgBack;
            thumbBack.style.backgroundImage = `url("${thumbUrl}")`;
            thumbBack.classList.remove('hidden');
        } else {
            thumbBack.classList.add('hidden');
        }
    }

    async saveTheme() {
        try {
            const response = await fetch('../admin_API/save_plan_card_theme.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    plan_id: this.currentPlanId,
                    theme: this.theme
                })
            });

            const data = await response.json();
            if (data.success) {
                alert('Plan card design saved successfully!');
                document.getElementById('cardDesignerModal').classList.add('hidden');
                if (window.loadPlans) window.loadPlans(); // Refresh the list
            } else {
                alert('Error: ' + data.message);
            }
        } catch (error) {
            console.error('Save error:', error);
            alert('Failed to save design. Check console.');
        }
    }
}

// Global instance
window.cardDesigner = new CardDesigner();
