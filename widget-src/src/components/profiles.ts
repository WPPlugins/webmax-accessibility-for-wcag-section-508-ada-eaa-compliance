import {acElements} from "../config/default";
import {groups} from "../config/enums";
import {createElement} from "../config/helpers";
import {handelProfileSelect} from "../config/functions";
import { defaultConfigInt } from "../config/interface";

const initProfiles=(bodyEl:HTMLBaseElement, config:defaultConfigInt)=>{
    acElements.acFeatureListInner.appendChild(acElements.acGroupSection)
    acElements.acGroupSectionTitle.innerText= "Accessibility Profiles";
    acElements.acGroupSection.appendChild(acElements.acGroupSectionTitle)

    groups.map((group:any)=>{
        const button = createElement("button",'ac-profiles__item',true,`${group.key}`);
        button.setAttribute('type','button')
        button.setAttribute('aria-label',`Profile ${group.label}`)
        button.innerHTML=`<svg aria-hidden='true' focusable='false' xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\">${group.icon}</svg> ${group.label}`;
        button.onclick=()=>handelProfileSelect(group.key,bodyEl);
        acElements.acGroupOptions.appendChild(button);
        acElements.acGroupSection.appendChild(acElements.acGroupOptions)
    })
}

export default initProfiles;