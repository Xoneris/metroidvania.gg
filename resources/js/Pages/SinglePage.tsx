import { Head } from '@inertiajs/react';
import { TGameThumbnail } from '@/types';
import LayoutWithAdSidebars from '@/Layouts/LayoutWithAdSidebars';
import GameThumbnail from '@/Components/GameThumbnails';
import AdComponents from '@/Components/AdComponent';
import useWindowSize from '@/hooks/useWindowSize';
import ClientOnly from '@/Components/ClientOnly';
import { useEffect } from 'react';

export default function SinglePage({ 
        games,
        pageTitle,
        pageDescription,
    }:{
        games:TGameThumbnail[], 
        pageTitle:string,
        pageDescription:string,
    }) {

    const { width, height } = useWindowSize()

    useEffect(() => {
        window.scrollTo(0, 0);
    }, []);

    return (
        <>
            <Head>
                <title>{pageTitle}</title>
                <meta name="description" content={pageDescription} />

                <meta property="og:title" content={pageTitle}/>
                <meta property="og:description" content={pageDescription} />
                <meta property="og:type" content="website"/>
                <meta property="og:url" content={"https://metroidvania.gg"} />
                <meta property="og:image" content={"https://metroidvania.gg/storage/thumbnails/" + games[0]?.slug + ".jpg"} />
                <meta property="og:site_name" content="Metroidvania.GG"/>

                <meta name="twitter:card" content="summary_large_image"/>
                <meta name="twitter:title" content={pageTitle}/>
                <meta name="twitter:description" content={pageDescription}/>
                <meta name="twitter:image" content={"https://metroidvania.gg/storage/thumbnails/" + games[0]?.slug + ".jpg"}/>
                <meta name="twitter:site" content="@metroidvania_gg"/>
            </Head>

            <LayoutWithAdSidebars>

                <section className="max-w-[1600px] w-full flex flex-col p-4 gap-2">
                    <h1 className="text-2xl">{pageTitle}</h1>
                    <hr className="bg-black w-full h-[2px]"/>

                    {/* <ClientOnly>
                        {
                            width > 807
                            ? <AdComponents dataAdSlot="8519452290" adWidth="728px" adHeight="90px" />
                            : <AdComponents dataAdSlot="9027822404" adWidth="320px" adHeight="100px" />
                        }
                    </ClientOnly> */}

                    <div className="w-full flex flex-wrap justify-around content-between">
                    {
                        games?.length > 0 
                        ? games.map((game,index) => (
                            <>
                                <GameThumbnail game={game} key={game.id}/>
                                
                                    {
                                        (index+1) % 10 === 0 && width < 704
                                        ? <ClientOnly>
                                            <AdComponents dataAdSlot="6692199453" adWidth="320px" adHeight="100px" />
                                        </ClientOnly>
                                        : null
                                    }
                                    {
                                        (index+1) % 16 === 0 && width > 704 && width < 808
                                            ? <ClientOnly>
                                                <AdComponents dataAdSlot="6692199453" adWidth="320px" adHeight="100px" />
                                            </ClientOnly>
                                            : null
                                    }
                                    {
                                        (index+1) % 16 === 0 && width > 808 && width < 1229
                                            ? <ClientOnly>
                                                <AdComponents dataAdSlot="8604046928" adWidth="728px" adHeight="90px" />
                                            </ClientOnly>
                                            : null
                                    }
                                    {
                                        (index+1) % 18 === 0 && width > 1228 && width < 1751
                                            ? <ClientOnly>
                                                <AdComponents dataAdSlot="8604046928" adWidth="728px" adHeight="90px" />
                                            </ClientOnly>
                                            : null
                                    }
                                    {
                                        (index+1) % 24 === 0 && width > 1750
                                            ? <ClientOnly>
                                                <AdComponents dataAdSlot="8604046928" adWidth="728px" adHeight="90px" />
                                            </ClientOnly>
                                            : null
                                    }
                                    
                                
                            </>
                        ))
                        : <h3 className="text-xl">Nothing here just yet</h3>
                    }
                    </div>
                </section>

            </LayoutWithAdSidebars>
        </>
    );
}
