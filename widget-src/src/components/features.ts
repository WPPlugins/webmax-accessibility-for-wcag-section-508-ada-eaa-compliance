import {acElements} from "../config/default";
import {createElement} from "../config/helpers";
import {features} from "../config/enums";
import {buttonAction} from "../config/functions";
import { defaultConfigInt } from "../config/interface";

const initFeatures=(bodyEl:HTMLBaseElement, config:defaultConfigInt)=>{
    // features map start
    features.map((feature:any,key:any)=>{
        // section
        const featureSection=createElement("div",'ac-features__section',true,`feature-${key}`);
        acElements.acFeatureListInner.appendChild(featureSection)
        // title
        const featureSectionTitle=createElement("h4",'ac-features__section-title',false);
        featureSectionTitle.innerText= feature.label;
        featureSection.appendChild(featureSectionTitle)

        // options
        const options= createElement("div",'ac-options',true, `feature-option-${key}`);
        // buttons append loop
        feature.options.map((item:any)=>{
            const button = createElement("button",'ac-options__item',true,item.key);
            button.setAttribute('type','button')
            button.setAttribute('aria-label',`Option ${item.label}`)
            if (item.key==="ac-text-to-voice"){
                button.onclick=()=>buttonAction(item.key,bodyEl);
                const optionTop= createElement("div",'text-to-voice-top',false);
                optionTop.innerHTML=`<svg aria-hidden='true' focusable='false' xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\">${item.icon}</svg> ${item.label}`;

                const labels= createElement("div",'text-to-voice-labels');
                labels.innerHTML=`<div class="text-to-voice-label" id="label1"></div>
                                  <div class="text-to-voice-label" id="label2"></div>
                                   <div class="text-to-voice-label" id="label3"></div>`

                button.appendChild(optionTop)
                button.appendChild(labels)
            }
            // @ts-ignore
            else if (item?.['hasMultiple']){
                const optionTop=createElement("div",'ac-options__item-top',false);
                optionTop.innerHTML=`<svg aria-hidden='true' focusable='false' xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\">${item.icon}</svg> ${item.label}`;

                const optionBottom= createElement("div",'ac-options__item-bottom',false);

                // @ts-ignore
                item.options.map((option)=>{
                    const optionButton= createElement("button",'ac-options__item-button',true,option.key);
                    optionButton.setAttribute('type','button')
                    optionButton.setAttribute('aria-label',`Option ${item.label}`)
                    optionButton.innerHTML=`<svg aria-hidden='true' focusable='false' xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\">${option.icon}</svg>`;
                    optionButton.onclick=()=>buttonAction(option.key,bodyEl);
                    optionBottom.appendChild(optionButton)
                })
                button.appendChild(optionTop)
                button.appendChild(optionBottom)
            }
            else if (item?.['adjustment']){
                const optionTop=createElement("div",'ac-options__item-top',false);
                optionTop.innerHTML=`<svg aria-hidden='true' focusable='false' xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\">${item.icon}</svg> ${item.label}`;

                const optionBottom= createElement("div",'ac-adjust-bar',false);

                const arrowButtonLeft= createElement("button",'ac-adjust-bar__left',false);
                arrowButtonLeft.setAttribute('type','button')
                arrowButtonLeft.setAttribute('aria-label',`Adjust left ${item.label}`)
                arrowButtonLeft.innerHTML=`<svg aria-hidden='true' focusable='false' viewBox="0 0 24 24">
                                        <path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z"></path>
                                    </svg>`;
                // @ts-ignore
                arrowButtonLeft.onclick=item.decrease;

                const arrowButtonRight= createElement("button",'ac-adjust-bar__right',false);
                arrowButtonRight.setAttribute('type','button')
                arrowButtonRight.setAttribute('aria-label',`Adjust right ${item.label}`)
                arrowButtonRight.innerHTML=`<svg aria-hidden='true' focusable='false' viewBox="0 0 24 24">
                                        <path d="M7.41,15.41L12,10.83L16.59,15.41L18,14L12,8L6,14L7.41,15.41Z"></path>
                                    </svg>`;
                // @ts-ignore
                arrowButtonRight.onclick=item.increase;

                const optionValue= createElement("span",'ac-adjust-bar__value',true,`${item.key}__value`)
                // @ts-ignore
                if (item.value===0){
                    optionValue.innerHTML=`Default`
                }else {
                    // @ts-ignore
                    optionValue.innerHTML = `${item.value}%`
                }

                optionBottom.appendChild(arrowButtonLeft)
                optionBottom.appendChild(optionValue);
                optionBottom.appendChild(arrowButtonRight);
                button.appendChild(optionTop)
                button.appendChild(optionBottom)
            }else {
                button.innerHTML=`<svg aria-hidden='true' focusable='false' xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\">${item.icon}</svg> ${item.label}`;
                button.onclick=()=>buttonAction(item.key,bodyEl);
            }
            options.appendChild(button);
        })
        featureSection.appendChild(options)
    })
}

export default initFeatures;