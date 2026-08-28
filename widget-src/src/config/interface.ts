export interface defaultConfigInt{
    interfaceLeadColor: string,
    accessibilityStatementLink: string,
    interfaceHeaderContent: string,
    interfacePosition: string,
    interfaceLanguage: string,
    triggerButtonColor: string,
    triggerHorizontalPosition: string,
    triggerVerticalPosition: string,

    triggerSize: string,
    triggerHorizontalOffset: string | number,
    triggerVerticalOffset: string | number,
    showOnMobile: boolean,
    "mobileTriggerHorizontal Position": string,
    "mobileTriggerVertical Position": string,
    mobileTriggerSize: string,
    mobileTriggerHorizontalOffset: string,
    mobileTriggerVerticalOffset: string
}

export interface widgetSizeInt{
    small:{
        key:string,
        label:string,
        size:string,
        value:number
    },
    default:{
        key:string,
        label:string,
        size:string,
        value:number
    },
    large:{
        key:string,
        label:string,
        size:string,
        value:number
    },
}