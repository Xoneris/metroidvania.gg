import { Head } from '@inertiajs/react';
import { GameData } from '@/types';
import LayoutWithAdSidebars from '@/Layouts/LayoutWithAdSidebars';
import { replaceMonthWithName } from "@/Utils/replaceMonthWithName";
import GameThumbnail from '@/Components/GameThumbnails';
import ClientOnly from '@/Components/ClientOnly';
import AdComponents from '@/Components/AdComponent';
import { useEffect } from 'react';
import useWindowSize from '@/hooks/useWindowSize';

export default function MostWanted({ games }:{games:GameData[]}) {

    const { width, height } = useWindowSize()

    useEffect(() => {
        window.scrollTo(0, 0);
    }, []);

    return (
        <>
            <Head>
                <title>{"Most wanted games"}</title>
                <meta name="description" content={`A list of most wanted games based on steam follower numbers`} />

                <meta property="og:title" content={"Most wanted games"}/>
                <meta property="og:description" content={`A list of most wanted games based on steam follower numbers`} />
                <meta property="og:type" content="website"/>
                <meta property="og:url" content={"https://metroidvania.gg/most-wanted"} />
                <meta property="og:image" content={"https://metroidvania.gg/storage/thumbnails/" + games.sort((a,b) => (b.followers ?? 0) - (a.followers ?? 0))[0]?.slug + ".jpg"} />
                <meta property="og:site_name" content="Metroidvania.GG"/>

                <meta name="twitter:card" content="summary_large_image"/>
                <meta name="twitter:title" content={"Most wanted games"}/>
                <meta name="twitter:description" content={`A list of most wanted games based on steam follower numbers`}/>
                <meta name="twitter:image" content={"https://metroidvania.gg/storage/thumbnails/" + games.sort((a,b) => (b.followers ?? 0) - (a.followers ?? 0))[0]?.slug + ".jpg"}/>
                <meta name="twitter:site" content="@metroidvania_gg"/>
            </Head>

            <LayoutWithAdSidebars>
                <section className="max-w-[1600px] flex flex-col p-4 gap-2">
                    <h1 className="text-2xl">Most Wanted Games</h1>
                    <hr className="bg-black w-full h-[2px]"/>

                    <div className="w-full flex flex-wrap">
                        {
                            games.sort((a,b) => (b.followers ?? 0) - (a.followers ?? 0)).map((game,index) => (

                                <>
                                    <div className="flex w-full xl:w-1/2 items-center justify-center grow py-2 gap-2">
                                        <p className="text-2xl w-[40px]">{index+1}.)</p>
                                        <GameThumbnail game={game} key={game.id} noReleaseDateBox={true}/>
                                        <div className="hidden md:flex flex-col grow">
                                            <h2 className="text-2xl ">{game.name}</h2>
                                            <p>Developer: {game.developer}</p>
                                            <p>Release date: {game.release_date ? replaceMonthWithName(game.release_date) : game.release_window}</p>
                                            <p>Has demo: {game.demo === 1 ? "Yes" : "No"}</p>
                                        </div>
                                    </div>
                                    {
                                        (index+1) % 10 === 0
                                        ? width > 967
                                            ? null
                                            : width > 807
                                                ? <ClientOnly>
                                                    <AdComponents dataAdSlot="8604046928" adWidth="728px" adHeight="90px" />
                                                </ClientOnly>
                                                : <ClientOnly>
                                                    <AdComponents dataAdSlot="6692199453" adWidth="320px" adHeight="100px" />
                                                </ClientOnly>
                                        : null
                                    
                                    }
                                </>
                            ))
                        }
                    </div>
                </section>
            </LayoutWithAdSidebars>
        </>
    )
}
