import {acElements, widgetSize} from "./default";
import {acValues as values} from "./helpers";
import {features, featuresMap, groupsMap} from "./enums";
import featureList from "../components/featureList";
import toggleButton from "../components/toggleButton";

const addReadingGuide=(bodyEl:HTMLBaseElement)=>{
    bodyEl.appendChild(acElements.acGuide);
    document.addEventListener('mousemove', function (event) {
        const yPosition = event.clientY + window.scrollY;
        acElements.acGuide.style.top = yPosition + 'px';
    });
}

const removeReadingGuide=(bodyEl:HTMLBaseElement)=>{
    const el=document.getElementById("ac-reading-guide-el")
    if (!el) return;
    bodyEl.removeChild(acElements.acGuide);
    document.removeEventListener('mousemove', function (event) {
        const yPosition = event.clientY + window.scrollY;
        acElements.acGuide.style.top = yPosition + 'px';
    });
}

// Text-to-Voice function
function speakNearestText(event:any) {
    const targets=document.getElementsByClassName('active-speak')
    // @ts-ignore
    Array.from(targets).forEach(
        (el) => el.classList.remove('active-speak')
    );    

    speechSynthesis.cancel();

    // const voices = window.speechSynthesis.getVoices();
    // const voice=voices.find(voice=>voice.name==="Google US English");
    const target = event.target;
    const nearestText = target.textContent || target.parentNode.textContent || target.parentNode.parentNode.textContent || '';

    const synth = window.speechSynthesis;
    const utterance = new SpeechSynthesisUtterance();
    utterance.lang="en-US";
    // utterance.voice= voice;
    utterance.volume = 1;
    utterance.rate = values.speechRate;
    utterance.pitch = 1;
    utterance.text = nearestText;
    

    if (event.target.classList.contains('text-to-voice-top') || event.target.classList.contains('ac-overlay')) {      
        speechSynthesis.cancel();
    } else {
        synth.speak(utterance);
    } 
    event.target.classList.add('active-speak')
}

const handelTextVoice=(key:string,bodyEl:HTMLBaseElement)=>{
    if (typeof speechSynthesis === 'undefined') return;

    // console.log(key,bodyEl);
    
    speechSynthesis.cancel();
    bodyEl.classList.remove(key)
    const label1=document.getElementById("label1");
    const label2=document.getElementById("label2");
    const label3=document.getElementById("label3");

    if (values.clicks === 3){
        values.clicks=0;
        values.speechRate=.8;
        label3.classList.remove('active')
        label1.classList.remove('active')
        label2.classList.remove('active')
        const targets=document.getElementsByClassName('active-speak')
        // @ts-ignore
        Array.from(targets).forEach(
            (el) => el.classList.remove('active-speak')
        );
    }else {
        values.clicks++;
        if (values.clicks > 1) {
            values.speechRate = values.speechRate + .2
        }
        bodyEl.classList.add(key)

        if (values.clicks ===1){
            label1.classList.add('active')
            label2.classList.remove('active')
            label3.classList.remove('active')
        }else if (values.clicks ===2){
            label2.classList.add('active')
            label1.classList.remove('active')
            label3.classList.remove('active')
        }else if (values.clicks ===3){
            label3.classList.add('active')
            label1.classList.remove('active')
            label2.classList.remove('active')
        }
    }

    if (bodyEl.classList.contains("ac-text-to-voice")){
        console.log('labib');
        document.addEventListener('click',speakNearestText)
    }else {
        speechSynthesis.cancel();
        document.removeEventListener('click',speakNearestText)
    }
}

const muteUnmuteSound=()=>{
    speechSynthesis.cancel();
    document.querySelectorAll("video, audio").forEach((elem) => {
        // @ts-ignore
        elem.muted = !elem.muted;
    });
}

function HTMLMagnifier(options:any) {
    const _this = this;

    // @ts-ignore
    _this.options = Object.assign({ zoom: 2, shape: 'circle', width: 200, height: 200 }, options);

    const magnifierTemplate = `<div class="ac-magnifier" id="ac-magnifier">
                               <div class="ac-magnifier-content"/>
                               <div class="ac-magnifier-glass"/>
                             </div>`;

    // @ts-ignore
    const MutationObserver = window.MutationObserver || window.WebKitMutationObserver;

    let magnifier: any,
        magnifierContent: any;
    let observerObj: any;
    let syncTimeout: number;
    let isVisible = false;
    let magnifierBody: any;
    let events:any = {};

    function setPosition(element: { style: any; innerHTML?: string; appendChild?: (arg0: Node) => void; querySelector?: ((arg0: string) => any) | ((arg0: string) => any); offsetLeft?: number; offsetTop?: number; css?: (arg0: string, arg1: string) => void; }, left: number, top: number) {
        element.style.left = `${left}px`;
        element.style.top = `${top}px`;
    }

    function setDimensions(element: { style: any; offsetLeft?: number; offsetTop?: number; css?: (arg0: string, arg1: string) => void; querySelector?: ((arg0: string) => any) | ((arg0: string) => any); innerHTML?: string; appendChild?: (arg0: Node) => void; }, width: number, height: number) {
        element.style.width = `${width}px`;
        element.style.height = `${height}px`;
    }

    function setupMagnifier() {
        switch(_this.options.shape) {
            case 'square':
                setDimensions(magnifier, _this.options.width, _this.options.height);
                break;
            case 'circle':
                setDimensions(magnifier, _this.options.width, _this.options.height);
                magnifier.style.borderRadius = '50%';
                break;
        }
        magnifierContent.style.WebkitTransform =
            magnifierContent.style.MozTransform =
                magnifierContent.style.OTransform =
                    magnifierContent.style.MsTransform =
                        magnifierContent.style.transform = `scale(${_this.options.zoom})`;
    }

    function isDescendant(parent: { style: { borderRadius: string; display: string; }; offsetLeft: number; offsetTop: number; css: (arg0: string, arg1: string) => void; querySelector: (arg0: string) => any; }, child: HTMLDivElement) {
        let node = child;
        while (node != null) {
            // @ts-ignore
            if (node == parent) {
                return true;
            }
            // @ts-ignore
            node = node.parentNode;
        }
        return false;
    }

    function syncContent() {
        if (isVisible) {
            prepareContent();
            syncViewport();
            //@ts-ignore
            syncScrollBars(e);
        }
    }

    function syncContentQueued() {
        if (isVisible) {
            window.clearTimeout(syncTimeout);
            syncTimeout = window.setTimeout(syncContent, 100);
        }
    }

    function domChanged() {
        if (isVisible) {
            syncContentQueued();
        }
    }

    function unBindDOMObserver() {
        if (observerObj) {
            observerObj.disconnect();
            observerObj = null;
        }
        if (document.removeEventListener) {
            document.removeEventListener('DOMNodeInserted', domChanged, false);
            document.removeEventListener('DOMNodeRemoved', domChanged, false);
        }
    }

    function bindDOMObserver() {
        if (MutationObserver) {
            observerObj = new MutationObserver(function(mutations: string | any[]) {
                for(let i = 0; i < mutations.length; i++) {
                    if (!isDescendant(magnifier, mutations[i].target)) {
                        try {
                            triggerEvent('checkMutation', mutations[i]);
                            domChanged();
                            break;
                        } catch (error) {
                            //
                        }
                    }
                }
            });
            observerObj.observe(document, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: [
                    'class',
                    'width',
                    'height',
                    'style'
                ],
                attributeOldValue: true
            });
        } else
        if (document.addEventListener) {
            document.addEventListener('DOMNodeInserted', domChanged, false);
            document.addEventListener('DOMNodeRemoved', domChanged, false);
        }
    }

    function triggerEvent(event: string, data: Node) {
        // @ts-ignore
        const handlers = events[event];
        if (handlers) {
            for(let i = 0; i < handlers.length; i++) {
                handlers[i].call(_this, data);
            }
        }
    }

    function syncViewport() {
        const x1 = magnifier.offsetLeft + 60;
        const y1 = magnifier.offsetTop + 60;
        const x2 = (document.documentElement.scrollLeft || document.body.scrollLeft);
        const y2 = (document.documentElement.scrollTop || document.body.scrollTop);
        const left = -x1 * _this.options.zoom - x2 * _this.options.zoom;
        const top = -y1 * _this.options.zoom - y2 * _this.options.zoom;
        setPosition(magnifierContent, left, top);
        // @ts-ignore
        triggerEvent('viewPortChanged', magnifierBody);
    }

    function removeSelectors(container: Node, selector: string) {
        // @ts-ignore
        const elements = container.querySelectorAll(selector);
        if (elements.length > 0) {
            for(let i = 0; i < elements.length; i++) {
                elements[i].parentNode.removeChild(elements[i]);
            }
        }
    }

    function prepareContent() {
        magnifierContent.innerHTML = '';
        const bodyOriginal = document.body;
        const bodyCopy = bodyOriginal.cloneNode(true);
        const color = bodyOriginal.style.backgroundColor;
        if (color) {
            magnifier.css('background-color', color);
        }
        // @ts-ignore
        bodyCopy.style.cursor = 'auto';
        // @ts-ignore
        bodyCopy.style.paddingTop = '0px';
        // @ts-ignore
        bodyCopy.setAttribute('unselectable', 'on');
        const canvasOriginal = bodyOriginal.querySelectorAll('canvas');
        // @ts-ignore
        const canvasCopy = bodyCopy.querySelectorAll('canvas');
        if (canvasOriginal.length > 0) {
            if (canvasOriginal.length === canvasCopy.length) {
                for(let i = 0; i < canvasOriginal.length; i++) {
                    let ctx = canvasCopy[i].getContext('2d');
                    try {
                        ctx.drawImage(canvasOriginal[i], 0, 0);
                    } catch (error) {
                        //
                    }
                }
            }
        }
        removeSelectors(bodyCopy, 'script');
        removeSelectors(bodyCopy, 'audio');
        removeSelectors(bodyCopy, 'video');
        removeSelectors(bodyCopy, '.ac-magnifier');
        triggerEvent('prepareContent', bodyCopy);
        magnifierContent.appendChild(bodyCopy);
        const width = document.body.clientWidth;
        const height = document.body.clientHeight;
        setDimensions(magnifierContent, width, height);
        magnifierBody = magnifierContent.querySelector('body');
        // @ts-ignore
        triggerEvent('contentUpdated', magnifierBody);
    }

    function initScrollBars() {
        // @ts-ignore
        triggerEvent('initScrollBars', magnifierBody);
    }

    function syncScroll(ctrl: any) {
        const selectors = [];
        if (ctrl.getAttribute) {
            if (ctrl.getAttribute('id')) {
                selectors.push('#' + ctrl.getAttribute('id'));
            }
            if (ctrl.className) {
                selectors.push('.' + ctrl.className.split(' ').join('.'));
            }
            for(let i = 0; i < selectors.length; i++) {
                let t = magnifierBody.querySelectorAll(selectors[i]);
                if (t.length == 1) {
                    t[0].scrollTop  = ctrl.scrollTop;
                    t[0].scrollLeft = ctrl.scrollLeft;
                    return true;
                }
            }
        } else
        if (ctrl == document) {
            syncViewport();
        }
        return false;
    }

    function syncScrollBars(e:any) {
        if (isVisible) {
            if (e && e.target) {
                syncScroll(e.target);
            } else {
                let scrolled = [];
                let elements = document.querySelectorAll('div');
                for(let i = 0; i < elements.length; i++) {
                    if (elements[i].scrollTop > 0) {
                        scrolled.push(elements[i]);
                    }
                }
                for(let i = 0; i < scrolled.length; i++) {
                    if (!isDescendant(magnifier, scrolled[i])) {
                        syncScroll(scrolled[i]);
                    }
                }
            }
            triggerEvent('syncScrollBars', magnifierBody);
        }
    }

    function makeDraggable(ctrl:any, options:any) {

        const _this = this;

        let dragObject:any = null;
        let dragHandler:any = null;

        options = options || {};
        options.exclude = [ 'INPUT', 'TEXTAREA', 'SELECT', 'A', 'BUTTON' ];

        if (options.handler) {
            dragHandler = ctrl.querySelector(options.handler);
        } else {
            dragHandler = ctrl;
        }

        function setPosition(element:any, left:any, top:any) {
            element.style.left = `${left}px`;
            element.style.top = `${top}px`;
        }

        let pos_y:any, pos_x:any, ofs_x:any, ofs_y:any;

        ctrl.style.cursor = 'move';

        function downHandler(e:any) {
            const target = e.target || e.srcElement;
            const parent = target.parentNode;

            if (target && (options.exclude.indexOf(target.tagName.toUpperCase()) == -1)) {
                if (!parent || (options.exclude.indexOf(parent.tagName.toUpperCase()) == -1)) {  // img in a
                    dragObject = ctrl;

                    const pageX = e.pageX || e.touches[0].pageX;
                    const pageY = e.pageY || e.touches[0].pageY;

                    ofs_x = dragObject.getBoundingClientRect().left - dragObject.offsetLeft;
                    ofs_y = dragObject.getBoundingClientRect().top  - dragObject.offsetTop;

                    pos_x = pageX - (dragObject.getBoundingClientRect().left + (document.documentElement.scrollLeft || document.body.scrollLeft));
                    pos_y = pageY - (dragObject.getBoundingClientRect().top  + (document.documentElement.scrollTop || document.body.scrollTop));

                    e.preventDefault();
                }
            }
        }

        function moveHandler(e:any) {
            if (dragObject !== null) {
                const pageX = e.pageX || e.touches[0].pageX;
                const pageY = e.pageY || e.touches[0].pageY;
                const left = pageX - pos_x - ofs_x - (document.documentElement.scrollLeft || document.body.scrollLeft);
                const top  = pageY - pos_y - ofs_y  - (document.documentElement.scrollTop || document.body.scrollTop);

                setPosition(dragObject, left, top);
                if (options.ondrag) {
                    options.ondrag.call(e);
                }
            }
        }

        function upHandler() {
            if (dragObject !== null) {
                dragObject = null;
            }
        }

        dragHandler.addEventListener('mousedown', function(e:any) {
            downHandler(e);
        });

        window.addEventListener('mousemove', function(e) {
            moveHandler(e);
        });

        window.addEventListener('mouseup', function(e) {
            // @ts-ignore
            upHandler(e);
        });

        dragHandler.addEventListener('touchstart', function(e:any) {
            downHandler(e);
        });

        window.addEventListener('touchmove', function(e) {
            moveHandler(e);
        });

        window.addEventListener('touchend', function(e) {
            // @ts-ignore
            upHandler(e);
        });

        return _this;

    }

    function init() {
        acElements.acMagnifierWrapper.innerHTML = magnifierTemplate;
        magnifier =  acElements.acMagnifierWrapper.querySelector('.ac-magnifier');
        document.body.appendChild(magnifier);
        magnifierContent = magnifier.querySelector('.ac-magnifier-content');
        if (window.addEventListener) {
            window.addEventListener('resize', syncContent, false);
            window.addEventListener('scroll', syncScrollBars, true);
        }
        makeDraggable(magnifier, { ondrag: syncViewport });
    }

    _this.setZoom = function(value:any) {
        _this.options.zoom = value;
        setupMagnifier();
    };

    _this.setShape = function(shape:any, width:any, height:any) {
        _this.options.shape = shape;
        if (width) {
            _this.options.width = width;
        }
        if (height) {
            _this.options.height = height;
        }
        setupMagnifier();
    };

    _this.setWidth = function(value:any) {
        _this.options.width = value;
        setupMagnifier();
    };

    _this.setHeight = function(value:any) {
        _this.options.height = value;
        setupMagnifier();
    };

    _this.getZoom = function() {
        return _this.options.zoom;
    };

    _this.getShape = function() {
        return _this.options.shape;
    };

    _this.getWidth = function() {
        return _this.options.width;
    };

    _this.getHeight = function() {
        return _this.options.height;
    };

    _this.isVisible = function() {
        return isVisible;
    };

    _this.on = function(event:any, callback:any) {
        events[event] = events[event] || [];
        events[event].push(callback);
    };

    _this.syncScrollBars = function() {
        //@ts-ignore
        syncScrollBars(e);
    };

    _this.syncContent = function() {
        syncContentQueued();
    };

    _this.hide = function() {
        unBindDOMObserver();
        magnifierContent.innerHTML = '';
        magnifier.style.display = 'none';
        isVisible = false;
    };

    _this.show = async function(event:any) {
        const acFeatures =document.getElementById("ac-features")
        const acOverlay =document.getElementById("ac-overlay")
        await acFeatures.removeAttribute("data-show")
        await acOverlay.removeAttribute("data-show")

        let left, top;
        if (event) {
            left = event.pageX;
            top = event.pageY;
        } else {
            left = 200;
            top = 200;
        }
        setupMagnifier();
        prepareContent();
        setPosition(magnifier, left, top);
        magnifier.style.display = '';
        syncViewport();
        //@ts-ignore
        syncScrollBars(e);
        initScrollBars();
        bindDOMObserver();
        isVisible = true;
    };

    init();

    return _this;
}

const increaseDecrease=(increase:any, key:any, value:any, className:any,bodyEl:any)=>{
    if (increase){
        if (values[value] >=100) return;
        bodyEl.classList.remove(`${className}-${values[value]}`)
        values[value] +=10;
    }else {
        if (values[value] <= -100) return;
        bodyEl.classList.remove(`${className}-${values[value]}`)
        values[value]-=10;
    }
    const el=document.getElementById(`${key}__value`)
    if (values[value] === 0){
        el.innerHTML=`Default`
    }else {
        bodyEl.classList.add(`${className}-${values[value]}`)
        el.innerHTML=`${values[value]}%`
    }
}

const handelProfileSelect=(key:any,bodyEl:any)=>{
    if (bodyEl.classList.contains(featuresMap.ac_reading_guide)){
        removeReadingGuide(bodyEl);
    }

    if (bodyEl.classList.contains(featuresMap.ac_text_to_voice)){
        handelTextVoice(key,bodyEl)
    }

    if (bodyEl?.classList?.contains(key)){
        if (bodyEl.classList.contains(featuresMap.ac_text_to_voice)) {
            document.removeEventListener('click', speakNearestText)
            speechSynthesis.cancel();
            bodyEl.classList.remove(featuresMap.ac_text_to_voice)
            values.clicks = 0;
            values.speechRate = .8;
            const labels = document.getElementsByClassName('text-to-voice-label')
            // @ts-ignore
            Array.from(labels).forEach(
                (el) => el.classList.remove('active')
            );
            const targets = document.getElementsByClassName('active-speak')
            // @ts-ignore
            Array.from(targets).forEach(
                (el) => el.classList.remove('active-speak')
            );
        }
        return removeBodyClasses(bodyEl)
    }else {
        removeBodyClasses(bodyEl)
        bodyEl.classList.add(key);
    }

    if(key === groupsMap.ac_seizure_safe){
        bodyEl.classList.add(featuresMap.ac_low_saturation)
    }

    if(key === groupsMap.ac_vision_impaired){
        bodyEl.classList.add(featuresMap.ac_readable_font)
        bodyEl.classList.add(featuresMap.ac_high_saturation)
    }

    if(key === groupsMap.ac_adhd_friendly){
        bodyEl.classList.add(featuresMap.ac_high_saturation)
        bodyEl.classList.add(featuresMap.ac_reading_guide)
        addReadingGuide(bodyEl);
    }

    if(key === groupsMap.ac_cognitive_disability){
        bodyEl.classList.add(featuresMap.ac_highlight_titles)
        bodyEl.classList.add(featuresMap.ac_highlight_links)
    }

    if(key === groupsMap.ac_blind_users){
        bodyEl.classList.add(featuresMap.ac_text_to_voice)
        handelTextVoice(key,bodyEl)

    }

    if(key === groupsMap.ac_color_blind){
        bodyEl.classList.add(featuresMap.ac_high_contrast)
        bodyEl.classList.add(featuresMap.ac_high_saturation)

    }

    if(key === groupsMap.ac_dyslexia){
        bodyEl.classList.add(featuresMap.ac_readable_font)

    }
}

function speakText(text:any) {
    const speechSynthesis = window.speechSynthesis;
    const utterance = new SpeechSynthesisUtterance(text);
    speechSynthesis.speak(utterance);
}

const voiceRecognition=(start=true,bodyEl:HTMLBaseElement)=>{
    if ('webkitSpeechRecognition' in window) {
        // @ts-ignore
        const recognition = new webkitSpeechRecognition();

        recognition.continuous = true;
        recognition.interimResults = true;

        recognition.onstart = () => {
            speakText("Voice recognition started");
            values.voiceRecognition =true;
        };

        recognition.onresult = (event:any) => {
            const result = event.results[event.results.length - 1];
            const transcript = result[0].transcript.toLowerCase();

            if (transcript.includes("open widget")){
                // @ts-ignore
                featureList.setAttribute('data-show',"true");
                acElements.acOverlay.setAttribute('data-show',"true");
            }
            if (transcript.includes("close widget")){
                // @ts-ignore
                featureList.removeAttribute('data-show');
                acElements.acOverlay.removeAttribute('data-show');
            }
            if (transcript.includes("align right")){
                bodyEl.classList.add(featuresMap.ac_align_right)
                bodyEl.classList.remove(featuresMap.ac_align_center)
                bodyEl.classList.remove(featuresMap.ac_align_left)
            }
            if (transcript.includes("align left")){
                bodyEl.classList.add(featuresMap.ac_align_left)
                bodyEl.classList.remove(featuresMap.ac_align_center)
                bodyEl.classList.remove(featuresMap.ac_align_right)
            }
            if (transcript.includes("align center")){
                bodyEl.classList.add(featuresMap.ac_align_center)
                bodyEl.classList.remove(featuresMap.ac_align_left)
                bodyEl.classList.remove(featuresMap.ac_align_right)
            }
            if (transcript.includes("text to voice")){
                bodyEl.classList.add(featuresMap.ac_text_to_voice)
                speakText("voice")
                return handelTextVoice(featuresMap.ac_text_to_voice,bodyEl);
            }
            if (transcript.includes("open magnifier")){
                bodyEl.classList.add(featuresMap.ac_text_magnifier)
                const acHandle=document.getElementById("ac-handle");
                if (acHandle){
                    bodyEl.removeChild(acHandle)
                }
                const acMagnifier=document.getElementById("ac-magnifier");
                if (acMagnifier){
                    bodyEl.removeChild(acMagnifier)
                }else {
                    // @ts-ignore
                    const magnifier = new HTMLMagnifier();
                    // @ts-ignore
                    magnifier.show();
                }
                return;
            }
            if (transcript.includes("reset")){
                resetTool(bodyEl);
            }
            // speakText(transcript);
        };

        recognition.onerror = (event:any) => {
            console.log('Error: ' + event.error);
        };

        recognition.onend = () => {
            recognition.stop();
            bodyEl.classList.remove(featuresMap.ac_voice_control)
            speakText('Voice recognition stopped.');
        };
        if (start){
            return recognition.start()
        }else {
            return recognition.stop()
        }
    } else {
        console.log('Web Speech API is not supported in this browser.');
    }
}

const removeBodyClasses=(bodyEl:HTMLBaseElement)=>{
    Object.keys(featuresMap).map(key=>{
        if (bodyEl.classList.contains(featuresMap[key])){
            bodyEl.classList.remove(featuresMap[key])
        }
    })

    Object.keys(groupsMap).map(key=>{
        if (bodyEl.classList.contains(groupsMap[key])) {
            bodyEl.classList.remove(groupsMap[key])
        }
    })

    const adjustValues=[10,20,30,40,50,60,70,80,90,100]
    adjustValues.map(key=>{
        bodyEl.classList.remove(`ac-zoom-${key}`);
        bodyEl.classList.remove(`ac-zoom--${key}`);
        bodyEl.classList.remove(`ac-font-${key}`);
        bodyEl.classList.remove(`ac-font--${key}`);
        bodyEl.classList.remove(`ac-line-${key}`);
        bodyEl.classList.remove(`ac-line--${key}`);
        bodyEl.classList.remove(`ac-letter-${key}`);
        bodyEl.classList.remove(`ac-letter--${key}`);
    })

    features.map((item:any)=>{
        item.options.map((option:any)=>{
            // @ts-ignore
            if (option.adjustment){
                const el= document.getElementById(`${option.key}__value`)
                if (!el) return;
                el.innerHTML="Default"
            }
        })
    });
}

const buttonAction=(key:any, bodyEl:HTMLBaseElement)=>{
    const acHandle=document.getElementById("ac-handle");

    if (acHandle){
        bodyEl.removeChild(acHandle)
    }
    if (key===featuresMap.ac_align_right){
        bodyEl.classList.remove(featuresMap.ac_align_center)
        bodyEl.classList.remove(featuresMap.ac_align_left)
    } else if (key===featuresMap.ac_align_center){
        bodyEl.classList.remove(featuresMap.ac_align_left)
        bodyEl.classList.remove(featuresMap.ac_align_right)
    } else if (key===featuresMap.ac_align_left){
        bodyEl.classList.remove(featuresMap.ac_align_center)
        bodyEl.classList.remove(featuresMap.ac_align_right)
    } else if (key===featuresMap.ac_light_contrast){
        bodyEl.classList.remove(featuresMap.ac_dark_contrast)
    } else if (key===featuresMap.ac_dark_contrast){
        bodyEl.classList.remove(featuresMap.ac_light_contrast)
    } else if (key===featuresMap.ac_high_saturation){
        bodyEl.classList.remove(featuresMap.ac_low_saturation)
    } else if (key===featuresMap.ac_low_saturation){
        bodyEl.classList.remove(featuresMap.ac_high_saturation)
    } else if (key===featuresMap.ac_big_black_cursor){
        bodyEl.classList.remove(featuresMap.ac_big_white_cursor)
    } else if (key===featuresMap.ac_big_white_cursor){
        bodyEl.classList.remove(featuresMap.ac_big_black_cursor)
    }

    if (key===featuresMap.ac_text_to_voice){
        return handelTextVoice(key,bodyEl);
    }

    if (bodyEl?.classList?.contains(key)){
        bodyEl.classList.remove(key)
    }else {
        bodyEl.classList.add(key)
    }

    if (key===featuresMap.ac_voice_control){
        if (values.voiceRecognition){
            values.voiceRecognition=false;
            return voiceRecognition(false,bodyEl)
        }
        return voiceRecognition(true,bodyEl)
    }

    if (key===featuresMap.ac_mute_sound){
        return muteUnmuteSound();
    }

    if (key===featuresMap.ac_text_magnifier && !acHandle){
        const acMagnifier=document.getElementById("ac-magnifier");
        if (acMagnifier){
            bodyEl.removeChild(acMagnifier)
        }else {
            // @ts-ignore
            const magnifier = new HTMLMagnifier();
            // @ts-ignore
            magnifier.show();
        }
        return;
    }

    if (key === featuresMap.ac_reading_guide){
        const el=document.getElementById("ac-reading-guide-el")
        if (el){
            removeReadingGuide(bodyEl);
        }else {
            addReadingGuide(bodyEl);
        }
    }
}

const handelSize=(key:any)=>{
    const el= document.getElementById("ac-wrapper")
    if (key===widgetSize.default.key){
        el.classList.remove(widgetSize.small.key)
        el.classList.remove(widgetSize.large.key)
    }else if (key===widgetSize.small.key){
        el.classList.remove(widgetSize.default.key)
        el.classList.remove(widgetSize.large.key)
    }else if (key===widgetSize.large.key){
        el.classList.remove(widgetSize.default.key)
        el.classList.remove(widgetSize.small.key)
    }
    el.classList.add(key)
}

// keyboard shortcut
const handelKeyboardShortcut=($event:any,bodyEl:HTMLBaseElement)=>{
    const acHandle=document.getElementById("ac-handle");
    if (acHandle){
        bodyEl.removeChild(acHandle)
    }

    if ($event.ctrlKey && ($event.key === "o" || $event.key === "O")){
        // @ts-ignore
        toggleButton.click()
    }

    if ($event.ctrlKey && ($event.key === ".")){
        if (bodyEl.classList.contains(featuresMap.ac_text_to_voice)){
            bodyEl.classList.remove(featuresMap.ac_text_to_voice)
        }else {
            bodyEl.classList.add(featuresMap.ac_text_to_voice)
        }
        return handelTextVoice(featuresMap.ac_text_to_voice,bodyEl);
    }

    if ($event.ctrlKey && ($event.key === "1")){
        handelProfileSelect(groupsMap.ac_seizure_safe,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "2")){
        handelProfileSelect(groupsMap.ac_vision_impaired,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "3")){
        handelProfileSelect(groupsMap.ac_adhd_friendly,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "4")){
        handelProfileSelect(groupsMap.ac_cognitive_disability,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "5")){
        handelProfileSelect(groupsMap.ac_keyboard_navigation,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "6")){
        handelProfileSelect(groupsMap.ac_blind_users,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "7")){
        handelProfileSelect(groupsMap.ac_color_blind,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "8")){
        handelProfileSelect(groupsMap.ac_dyslexia,bodyEl)
    }

    if ($event.ctrlKey && ($event.key === "0")){
        resetTool(bodyEl)
    }

    if ($event.ctrlKey && (($event.key === "m")|| ($event.key === "M"))){
        const acMagnifier=document.getElementById("ac-magnifier");
        if (acMagnifier){
            bodyEl.removeChild(acMagnifier)
        }else {
            // @ts-ignore
            const magnifier = new HTMLMagnifier();
            // @ts-ignore
            magnifier.show();
        }
    }

    // if ($event.ctrlKey && ($event.key === "/")){
    //     if (bodyEl.classList.contains(featuresMap.ac_voice_control)){
    //         bodyEl.classList.remove(featuresMap.ac_voice_control)
    //     }else {
    //         bodyEl.classList.add(featuresMap.ac_voice_control)
    //     }
    //     return voiceRecognition(true);
    // }
}

//Reset button action
function resetTool(bodyEl:HTMLBaseElement) {
    values.zoom= 0;
    values.fontSize= 0;
    values.lineHeight= 0;
    values.letterSpacing= 0;
    removeReadingGuide(bodyEl);
    removeBodyClasses(bodyEl);

    // stop text to voice
    if (values.clicks > 0) {
        document.removeEventListener('click',speakNearestText)
        speechSynthesis.cancel();
        bodyEl.classList.remove(featuresMap.ac_text_to_voice)
        values.clicks=0;
        values.speechRate=.8;
        const labels=document.getElementsByClassName('text-to-voice-label')
        // @ts-ignore
        Array.from(labels).forEach(
            (el) => el.classList.remove('active')
        );
        const targets=document.getElementsByClassName('active-speak')
        // @ts-ignore
        Array.from(targets).forEach(
            (el) => el.classList.remove('active-speak')
        );
    }
    const acMagnifier=document.getElementById("ac-magnifier");
    if (acMagnifier){
        bodyEl.removeChild(acMagnifier)
    }
}

export {
    addReadingGuide,
    removeReadingGuide,
    speakNearestText,
    handelTextVoice,
    muteUnmuteSound,
    HTMLMagnifier,
    increaseDecrease,
    handelProfileSelect,
    speakText,
    voiceRecognition,
    removeBodyClasses,
    buttonAction,
    handelSize,
    handelKeyboardShortcut,
    resetTool
};