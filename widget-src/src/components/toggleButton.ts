import {acElements} from "../config/default";
import { defaultConfigInt } from "../config/interface";

const initToggleButton=(bodyEl:HTMLBaseElement, config:defaultConfigInt)=>{
    acElements.acToggleButton.setAttribute('type','button')
    // Accessible name for the trigger; the icon is decorative (aria-hidden).
    acElements.acToggleButton.setAttribute('aria-label','Accessibility options')
    acElements.acToggleButton.setAttribute('aria-controls', acElements.acFeatureList.id)
    acElements.acToggleButton.setAttribute('aria-expanded','false')
    acElements.acToggleButton.innerHTML= `<svg aria-hidden='true' focusable='false' viewBox="0 0 53 65" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M26.3124 14.7239C30.1711 14.7239 33.3055 11.5895 33.3055 7.73086C33.3055 3.87219 30.1711 0.737793 26.3124 0.737793C22.4537 0.737793 19.3193 3.87219 19.3193 7.73086C19.3193 11.5895 22.4537 14.7239 26.3124 14.7239Z" fill="white"/>
                                <path d="M48.2911 14.8239L48.2287 14.8364L48.1787 14.8489C48.0539 14.8863 47.929 14.9238 47.8041 14.9613C45.4814 15.6481 34.2051 18.8199 26.2505 18.8199C18.8703 18.8199 8.60547 16.0727 5.32122 15.1361C4.99654 15.0112 4.65938 14.8988 4.32221 14.8114C1.94956 14.187 0.326172 16.5971 0.326172 18.795C0.326172 20.9803 2.28673 22.0168 4.25977 22.766V22.8035L16.148 26.5123C17.3593 26.9743 17.684 27.4489 17.8463 27.861C18.3583 29.1847 17.9462 31.8071 17.8088 32.7187L17.0846 38.3381L13.076 60.3538C13.0635 60.4162 13.0511 60.4786 13.0386 60.5411L13.0136 60.7034C12.7264 62.7139 14.1999 64.6745 17.0096 64.6745C19.4572 64.6745 20.5436 62.9887 21.0057 60.6909C21.0057 60.6909 24.5022 41.0104 26.2505 41.0104C27.9987 41.0104 31.5952 60.6909 31.5952 60.6909C32.0697 62.9887 33.1436 64.6745 35.5912 64.6745C38.4009 64.6745 39.887 62.7139 39.5873 60.6909C39.5623 60.5161 39.5248 60.3538 39.4874 60.1789L35.4289 38.3631L34.7046 32.7436C34.1801 29.4719 34.6047 28.3854 34.7421 28.1357C34.7421 28.1357 34.7546 28.1232 34.7546 28.1107C34.8919 27.861 35.5038 27.299 36.9399 26.7621L48.0913 22.8659C48.1538 22.8534 48.2287 22.8285 48.2911 22.8035C50.2892 22.0542 52.2872 21.0178 52.2872 18.8199C52.2872 16.6221 50.6638 14.1995 48.2911 14.8239Z" fill="white"/>
                              </svg>`;
    acElements.acToggleButton.classList.add(config.triggerSize);
    acElements.acWrapperInner.appendChild(acElements.acToggleButton)
}

export default initToggleButton;