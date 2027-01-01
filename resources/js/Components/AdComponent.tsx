import { usePage } from "@inertiajs/react";
import axios from "axios";
import { useEffect, useRef, useState } from "react";

const pageTypes: Record<string, "home"|"game"|"list"> = {
    Home: "home",
    GamePage: "game",
    SinglePage: "list",
    AllGames: "list",
    Released: "list",
    MostWanted: "list",
    SteamSale: "list",
    GoGSale: "list",
}

export default function AdComponents({ 
        dataAdSlot, adWidth, adHeight, isManagedAdSlot = true
    }:{
        dataAdSlot:string, 
        adWidth:"728px"|"320px"|"160px", 
        adHeight:"100px"|"90px"|"600px",
        isManagedAdSlot?: boolean
}){

    const isDevEnv = import.meta.env.DEV

    const adtexts = [
        "Support MV.GG by whitelisting this site in your Adblock. No intrusive ads I promise!",
        "Running this site costs about ~20$ each month. Consider disabling your Adblock!",
        "Silksong actually released, can you believe it? It's actually real! Holy.",
        "Did you know: About ~33% of people using the Internet use Adblock.",
        "This is where I could promote your cool Metroidvania. Interested? metroidvaniagg @gmail.com.",
        "Funfact: Symphony of the Night initally underperformed in sales. It's popularity came later.",
        "Funfact: The term Metroidvania was invented by Fans and not by developers!"
    ]

    const [managedContent, setManagedContent] = useState({
        id: 0,
        media: "",
        link: "",
    })

    const pageType = pageTypes[usePage().component] ?? "other"
    const managedAdRef = useRef<HTMLDivElement>(null)
    const googleAdRef = useRef<HTMLModElement>(null)

    const openInNewTab = (href:string) => {
        const a = document.createElement('a')
        a.href = href
        a.target = "_blank"
        a.click()
    }

    useEffect(() => {

        if (isManagedAdSlot) {

            let BASE_API_URL = ""

            if(isDevEnv){
                BASE_API_URL = "http://localhost:8000/api" 
            } else {
                BASE_API_URL = "https://metroidvania.gg/api"
            }
            
            const getManagedContent = async () => {
                
                const size = (adWidth.slice(0, -2) + "x" + adHeight).toString()
                const res = await fetch(BASE_API_URL + `/managed-content/${size}`)
                const data = await res.json()
                setManagedContent(data)
            }
            
            getManagedContent()
        }        
        

        try {
            // @ts-ignore
            (window.adsbygoogle = window.adsbygoogle || []).push({});
        }
        catch (e) {
            console.log("AdSense Error: ", e)
        }

    },[]);

    // Counts a view once at least half of the managed ad was on screen for one second.
    useEffect(() => {

        const managedAd = managedAdRef.current

        if (!managedAd || !managedContent.id) return

        let isOnScreen = false
        let timer: number|undefined

        const countView = () => {

            // A Google ad covers the managed ad, so nobody sees it.
            if (googleAdRef.current?.dataset.adStatus === "filled") return

            stop()
            axios.post(`/managed-content/${managedContent.id}/seen`, { page_type: pageType })
                .catch(() => {})
        }

        const restartTimer = () => {
            window.clearTimeout(timer)
            if (isOnScreen && !document.hidden) {
                timer = window.setTimeout(countView, 1000)
            }
        }

        const observer = new IntersectionObserver((entries) => {
            isOnScreen = entries[entries.length - 1].intersectionRatio >= 0.5
            restartTimer()
        }, { threshold: 0.5 })

        const stop = () => {
            window.clearTimeout(timer)
            observer.disconnect()
            document.removeEventListener("visibilitychange", restartTimer)
        }

        observer.observe(managedAd)
        document.addEventListener("visibilitychange", restartTimer)

        return stop

    },[managedContent.id]);

    return (

        <div className={`relative ${adHeight === "600px" ? "m-4 w-[calc(100%-32px)]" : "my-4 w-full" } flex justify-center items-center grow`} style={{minWidth: adWidth, minHeight: adHeight}}>

            {
                // managedContent.media !== ""
                isManagedAdSlot
                ? <a 
                    href={managedContent?.link}
                    onClick={(e) => {
                        e.preventDefault()
                        openInNewTab(`/managed-content/${managedContent?.id}?page_type=${pageType}`)
                    }}
                >
                    <div 
                        ref={managedAdRef}
                        className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 flex justify-center items-center rounded-lg border hover:cursor-pointer" 
                        style={{
                            minWidth:adWidth, 
                            minHeight:adHeight,
                            backgroundImage: `url('/storage/managed-images/${managedContent?.media}')`
                        }}
                    >
                    </div>
                </a>
                : <div 
                    className="absolute p-4 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 flex justify-center items-center rounded-lg border border-black bg-[#ccc]" 
                    style={{width:adWidth, height:adHeight}}
                >
                    <p className="text-sm text-[#555] text-center">
                        {adtexts[Math.floor(Math.random() * adtexts.length)]}
                    </p>
                </div>
            }

            <ins className="adsbygoogle"
                ref={googleAdRef}
                style={{display:"inline-block", width:adWidth, height:adHeight}}
                data-ad-client="ca-pub-7981802089975633"
                data-ad-slot={dataAdSlot}
            ></ins>

        </div>
    )
}
