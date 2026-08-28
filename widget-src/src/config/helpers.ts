import {widgetSize} from "./default";

const createElement=(type:any, className:string|string[], hasId:boolean=true, id:any=null)=>{
    const el=document.createElement(type);
    if (className) {
        if (typeof className === "object"){
            className.map(cls=>{
                el.classList.add(cls)
            })
        } else {
            el.className = className;
        }
    }
    if (hasId) {
        if (id) {
            el.id = id;
        } else {
            el.id = className;
        }
    }
    return el;
}

const handelSize=(key:string)=>{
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

const acValues:any={
    zoom: 0,
    fontSize: 0,
    lineHeight: 0,
    letterSpacing: 0,
    selectedText:"",
    voiceRecognition:false,
    speechRate:.8,
    clicks:0,
}

export {createElement,handelSize,acValues};