import {createElement} from "./helpers";
import {defaultConfigInt, widgetSizeInt} from "./interface";

let defaultConfig:defaultConfigInt={
    interfaceLeadColor: "#B41F64",
    accessibilityStatementLink: "#",
    interfaceHeaderContent: "Webaccess",
    interfacePosition: "right",
    interfaceLanguage: "EN",
    triggerButtonColor: "#B41F64",
    triggerHorizontalPosition: "right",
    triggerVerticalPosition: "bottom",

    triggerSize: "medium",
    triggerHorizontalOffset: "20",
    triggerVerticalOffset: "20",
    showOnMobile: true,
    "mobileTriggerHorizontal Position": "right",
    "mobileTriggerVertical Position": "bottom",
    mobileTriggerSize: "medium",
    mobileTriggerHorizontalOffset: "20",
    mobileTriggerVerticalOffset: "20"
}

const acElements={
    acWrapper: createElement('div','ac-wrapper'),
    acWrapperInner: createElement('div','ac-wrapper__inner',false),
    acOverlay: createElement('div','ac-overlay'),
    acToggleButton: createElement('button','ac-toggle'),
    acFeatureList: createElement('div','ac-features'),
    acFeatureHead: createElement('div','ac-features__head',false),
    acFeatureHeadRight: createElement('div','ac-features__head-right',false),
    acFeatureHeadClose: createElement('button','ac-features__head-close-button'),
    acFeatureListInner: createElement('div','ac-features__inner'),
    acWidgetSection: createElement('div',['ac-features__section', 'ac-features__section--ws'],false),
    acWidgetSectionTitle: createElement('h4','ac-features__section-title',false),
    acWidgetOptions: createElement('div','ac-widget-size-options'),
    acGroupSection: createElement('div','ac-features__section',false),
    acGroupSectionTitle: createElement('h4','ac-features__section-title',false),
    acGroupOptions: createElement('div','ac-profiles'),
    acResetButton: createElement('button','ac-reset-button'),
    acPoweredBy: createElement('div','ac-powered-by'),
    acGuide:createElement('div','ac-reading-guide-el'),
    acMagnifierWrapper: createElement('div','ac-magnifier-wrapper'),
}

const widgetSize:any={
    small:{
        key:"ac-small",
        label:"S",
        size:"s",
        value:-20
    },
    default:{
        key:"ac-default",
        label:"M",
        size:"m",
        value:0
    },
    large:{
        key:"ac-large",
        label:"L",
        size:"l",
        value:20
    },
}

export {defaultConfig,acElements,widgetSize}