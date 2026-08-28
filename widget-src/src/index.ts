import {acElements, defaultConfig} from "./config/default";
import toggleButton from "./components/toggleButton";
import initHeader from "./components/header";
// @ts-ignore
import {createPopper} from "@popperjs/core";
import initProfiles from "./components/profiles";
import initFeatureList from "./components/featureList";
import initResetButton from "./components/resetButton";
import defaultInit from "./components/defaultInit";
import { defaultConfigInt } from "./config/interface";
import axios from "axios";

const initADA=(bodyEl:any, config:defaultConfigInt)=>{
    defaultInit();

    document.documentElement.style.setProperty('--primary', config.interfaceLeadColor);
    document.documentElement.style.setProperty('--triggerColor', config.triggerButtonColor);

    acElements.acWrapper.style[config.triggerHorizontalPosition]=config.triggerHorizontalOffset;
    acElements.acWrapper.style[config.triggerVerticalPosition]=config.triggerVerticalOffset;

    acElements.acWrapper.append(acElements.acWrapperInner)
    acElements.acWrapperInner.appendChild(acElements.acOverlay)

    toggleButton(bodyEl, config)
    initHeader(bodyEl, config)
    initProfiles(bodyEl, config)
    initFeatureList(bodyEl, config)
    initResetButton(bodyEl, config)

    // Styles are enqueued locally by the WordPress plugin (public/css/styles.css).
    // Do not load remote CSS — WordPress.org Guideline: no remote asset offloading.

    const popperInstance = createPopper(acElements.acToggleButton, acElements.acFeatureList, {
        placement:"top-start",
        modifiers: [
            {
                name: 'offset',
                options: {
                    offset: [0, -50],
                },
            },
        ],
    });

    acElements.acToggleButton.onclick=()=>{
        acElements.acFeatureList.toggleAttribute('data-show');
        acElements.acOverlay.toggleAttribute('data-show');
        popperInstance.update();
    }

    acElements.acFeatureHeadClose.onclick=()=>{
        acElements.acFeatureList.toggleAttribute('data-show');
        acElements.acOverlay.toggleAttribute('data-show');
        popperInstance.update();
    }

    acElements.acOverlay.onclick=()=>{
        acElements.acFeatureList.toggleAttribute('data-show');
        acElements.acOverlay.toggleAttribute('data-show');
        popperInstance.update();
    }

    bodyEl.appendChild(acElements.acWrapper);
}

const scripts=document.currentScript;
let queryString = '';
if (scripts && "src" in scripts) {
    queryString = scripts.src.replace(/^[^\?]+\??/, '');
}
const queryParams = queryString.split('&');
const params: any={
    stage:null,
    appId:null,
}

queryParams.map((param)=>{
    const newParam=param.split('=')
    return params[newParam[0]]=newParam[1]
})

window.onload=($event)=>{
    if (params?.stage){
        if (params.stage === 'wix'){
            acElements.acWrapper.classList.add('ac-wix')
        }

        if (params.stage === 'wp'){
            acElements.acWrapper.classList.add('ac-wp')
        }

        if (params.stage === 'weebly'){
            acElements.acWrapper.classList.add('ac-weebly')
        }

        if (params.stage === 'squarespace'){
            acElements.acWrapper.classList.add('ac-squarespace')
        }

        if (params.stage === 'shopify'){
            acElements.acWrapper.classList.add('ac-shopify')
        }

        if (params.stage === 'joomla'){
            acElements.acWrapper.classList.add('ac-joomla')
        }

        if (params.stage === 'webflow'){
            acElements.acWrapper.classList.add('ac-webflow')
        }

        if (params.stage === 'bigcommerce'){
            acElements.acWrapper.classList.add('ac-bigcommerce')
        }
    }

    axios.get(`https://webmax.co/api/initWidget?siteID=${params.appId}`)
        .then((res)=>{
            const {data}=res;
            // @ts-ignore
            initADA($event.target["body"], data?.config || defaultConfig)
        })
        .catch(e=>{
            console.log(e)
        })
}
