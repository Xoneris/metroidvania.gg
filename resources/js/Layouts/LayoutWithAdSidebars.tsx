import ClientOnly from "@/Components/ClientOnly";
import Footer from "./Components/Footer";
import Header from "./Components/Header";
import AdComponents from "@/Components/AdComponent";
import useWindowSize from "@/hooks/useWindowSize";

export default function LayoutWithAdSidebars({
        children, 
        noHeaderAd,
    }:{
        children: React.ReactNode, 
        noHeaderAd?:boolean,
}) {

    const { width, height } = useWindowSize()

    return (
        <div className="flex flex-col min-h-screen">
            <Header/>
            <main className="grow w-full bg-[#eeeeee]">

                <div className="max-w-[1920px] m-auto flex">

                    {/* The sidebars keep their space before the ads load, so the page doesn't jump. */}
                    <div className="hidden min-[968px]:block shrink-0 w-[192px] sticky mt-0 top-0 max-h-[600px]">
                        <ClientOnly>
                            {
                                width > 967
                                ? <AdComponents dataAdSlot="7056813920" adWidth="160px" adHeight="600px" />
                                : null
                            }
                        </ClientOnly>
                    </div>

                    <div className="flex flex-col w-full">
                        <ClientOnly>
                            {
                                noHeaderAd
                                ? null
                                // : width > 1210
                                // ? <AdComponents dataAdSlot="5552160565" adWidth="970px" adHeight="90px" />
                                : width > 807
                                ? <AdComponents dataAdSlot="8519452290" adWidth="728px" adHeight="90px" />
                                : <AdComponents dataAdSlot="9027822404" adWidth="320px" adHeight="100px" />
                            }
                        </ClientOnly>
                        
                        {children}
                    </div>
                    <div className="hidden min-[1421px]:block shrink-0 w-[192px] sticky mt-0 top-0 max-h-[600px]">
                        <ClientOnly>
                            {
                                width > 1420
                                ? <AdComponents dataAdSlot="3817789955" adWidth="160px" adHeight="600px" />
                                : null
                            }
                        </ClientOnly>
                    </div> 
                    
                </div>

            </main>
            <Footer/>
        </div>
    )
}