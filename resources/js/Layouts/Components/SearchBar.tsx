import { Link } from "@inertiajs/react"
import { useEffect, useRef, useState } from "react"

type SearchResult = {
    id: number,
    name: string,
    slug: string,
}

const MIN_SEARCH_LENGTH = 3
const SEARCH_DELAY_MS = 250

export default function SearchBar () {

    const [search, setSearch] = useState("")
    const [results, setResults] = useState<SearchResult[]>([])
    const [status, setStatus] = useState<"loading" | "done" | "error">("loading")
    const [isOpen, setIsOpen] = useState(false)
    const containerRef = useRef<HTMLDivElement>(null)

    const searchTerm = search.trim()
    const isLongEnough = searchTerm.length >= MIN_SEARCH_LENGTH

    useEffect(() => {

        if (!isLongEnough) return

        setStatus("loading")

        // Wait for a short pause in typing, and drop answers to older searches.
        const controller = new AbortController()
        const timer = setTimeout(async () => {
            try {
                const response = await fetch("/search?q=" + encodeURIComponent(searchTerm), {
                    headers: { Accept: "application/json" },
                    signal: controller.signal,
                })
                if (!response.ok) throw new Error("Search failed: " + response.status)

                const games = await response.json()
                if (controller.signal.aborted) return
                setResults(games)
                setStatus("done")
            } catch {
                if (!controller.signal.aborted) setStatus("error")
            }
        }, SEARCH_DELAY_MS)

        return () => {
            clearTimeout(timer)
            controller.abort()
        }
    }, [searchTerm, isLongEnough])

    useEffect(() => {

        const closeOnOutsideClick = (event: MouseEvent) => {
            if (!containerRef.current?.contains(event.target as Node)) setIsOpen(false)
        }

        document.addEventListener("mousedown", closeOnOutsideClick)
        return () => document.removeEventListener("mousedown", closeOnOutsideClick)
    }, [])

    const handleSelect = () => {
        setSearch("")
        setIsOpen(false)
    }

    return (
        <div 
            ref={containerRef} 
            className="relative w-full md:w-48 lg:w-64"
            onKeyDown={(e) => { if (e.key === "Escape") setIsOpen(false) }}
        >
            <input
                type="text"
                value={search}
                onChange={(e) => { setSearch(e.target.value); setIsOpen(true) }}
                onFocus={() => setIsOpen(true)}
                placeholder="Search games..."
                aria-label="Search games"
                autoComplete="off"
                className="w-full px-2 py-1 text-sm text-white bg-mainDark border border-[#999999] rounded-lg focus:border-mainOrange focus:ring-0"
            />

            {
                isOpen && isLongEnough
                ? <div className="absolute z-50 top-full left-0 mt-1 w-full md:w-80 max-h-96 overflow-y-auto [scrollbar-width:thin] [scrollbar-color:#dd8500_transparent] bg-secondaryDark border border-mainOrange rounded-lg">
                    {
                        status === "loading"
                        ? <p className="p-2">Searching...</p>
                        : status === "error"
                        ? <p className="p-2">Search failed, please try again.</p>
                        : results.length === 0
                        ? <p className="p-2">No games found.</p>
                        : results.map((game) => (
                            <Link 
                                key={game.id} 
                                href={"/Game/" + game.slug} 
                                onClick={handleSelect}
                                className="flex items-center gap-2 p-2 hover:text-mainOrange focus:text-mainOrange"
                            >
                                <img
                                    src={"/storage/thumbnails/" + game.slug + ".jpg"}
                                    alt=""
                                    loading="lazy"
                                    className="w-24 h-[45px] shrink-0 rounded-md bg-[#ccc]"
                                />
                                <span>{game.name}</span>
                            </Link>
                        ))
                    }
                </div>
                : null
            }
        </div>
    )
}
