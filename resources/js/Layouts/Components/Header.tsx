import { Link } from "@inertiajs/react"
import Logo from "../../../assets/Logo.png"
import Navigation from "./Navigation"
import HeaderDateDisplay from "./HeaderDateDisplay"
import SearchBar from "./SearchBar"
import ClientOnly from "@/Components/ClientOnly"

export default function Header () {

    return (
        <header className="bg-mainDark border-b border-mainOrange text-white">

            <div className="max-w-[1920px] flex justify-between items-center bg-[#111111] px-2 py-2.5 text-sm text-[#999999]">
                <ClientOnly>
                    <HeaderDateDisplay />
                </ClientOnly>
                <p className="flex sm:hidden"></p>

                <div className="flex flex-col md:flex-row md:items-center gap-2 w-full sm:w-auto">
                    <SearchBar />

                    <div className="flex gap-1">
                        <p><a href="https://twitter.com/metroidvania_gg" target="_blank" className="hover:underline hover:cursor-pointer">Twitter</a> | </p>
                        <p><a href="https://youtube.com/@metroidvaniagg" target="_blank" className="hover:underline hover:cursor-pointer">YouTube</a> | </p>
                        <p><a href="https://discord.gg/f64tqHPZCh" target="_blank" className="hover:underline hover:cursor-pointer">Discord</a> | </p>
                        <Link href="/SubmitGame">
                            <p className="hover:underline hover:cursor-pointer">
                                Submit a Game
                            </p>
                        </Link>
                    </div>
                </div>

            </div>

            <div className="max-w-[1920px] flex flex-row lg:flex-col justify-between lg:justify-center items-center m-auto">

                <Link href="/">
                    <div className="flex p-2 w-full m-auto">
                        <img src={Logo} alt="logo" className="w-12 h-12" />
                        <span className="text-mainOrange text-4xl font-extrabold hidden sm:block">MetroidVania.GG</span>
                        <span className="text-mainOrange text-4xl font-extrabold block sm:hidden ">MV.GG</span>
                    </div>
                </Link>

                <Navigation />

            </div>
        </header>
    )
}