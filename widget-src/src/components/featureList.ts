import {acElements} from "../config/default";
import { defaultConfigInt } from "../config/interface";
import initFeatures from "./features";

const initFeatureList=(bodyEl:HTMLBaseElement, config:defaultConfigInt)=>{
    acElements.acFeatureList.classList.add(`h-${config.interfacePosition}`);
    acElements.acWrapperInner.append(acElements.acFeatureList)

    initFeatures(bodyEl,config);
}

export default initFeatureList;