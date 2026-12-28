import { Link, router } from "@inertiajs/react"
import { KeyboardEvent, useEffect, useRef, useState } from "react"

type SearchResult = {
    id: number,
    name: string,
    slug: string,
}

const MIN_SEARCH_LENGTH = 3
const SEARCH_DELAY_MS = 250
const LIST_ID = "search-results"
const optionId = (index: number) => "search-result-" + index

export default function SearchBar () {

    const [search, setSearch] = useState("")
    const [results, setResults] = useState<SearchResult[]>([])
    const [status, setStatus] = useState<"loading" | "done" | "error">("loading")
    const [isOpen, setIsOpen] = useState(false)
    const [activeIndex, setActiveIndex] = useState(-1)
    const containerRef = useRef<HTMLDivElement>(null)
    // Set when Enter is pressed before the results have arrived.
    const openFirstResult = useRef(false)

    const searchTerm = search.trim()
    const isLongEnough = searchTerm.length >= MIN_SEARCH_LENGTH
    const isDropdownShown = isOpen && isLongEnough
    const isListShown = isDropdownShown && status === "done" && results.length > 0

    const close = () => {
        setIsOpen(false)
        setActiveIndex(-1)
        openFirstResult.current = false
    }

    const handleSelect = () => {
        setSearch("")
        close()
    }

    const openGame = (game: SearchResult) => {
        handleSelect()
        router.visit("/Game/" + game.slug)
    }

    useEffect(() => {

        setActiveIndex(-1)
        openFirstResult.current = false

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

                const games: SearchResult[] = await response.json()
                if (controller.signal.aborted) return
                if (openFirstResult.current && games.length > 0) {
                    openGame(games[0])
                    return
                }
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
            if (!containerRef.current?.contains(event.target as Node)) close()
        }

        document.addEventListener("mousedown", closeOnOutsideClick)
        return () => document.removeEventListener("mousedown", closeOnOutsideClick)
    }, [])

    useEffect(() => {
        if (activeIndex >= 0) {
            document.getElementById(optionId(activeIndex))?.scrollIntoView({ block: "nearest" })
        }
    }, [activeIndex])

    const handleInputKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {

        // While an input method is composing text, these keys belong to it.
        if (e.nativeEvent.isComposing) return

        if (e.key === "Tab") {
            close()
        } else if (e.key === "ArrowDown" || e.key === "ArrowUp") {
            e.preventDefault()
            setIsOpen(true)
            if (!isListShown) return
            const lastIndex = results.length - 1
            setActiveIndex(e.key === "ArrowDown"
                ? (activeIndex >= lastIndex ? 0 : activeIndex + 1)
                : (activeIndex <= 0 ? lastIndex : activeIndex - 1)
            )
        } else if (e.key === "Enter" && isLongEnough) {
            e.preventDefault()
            setIsOpen(true)
            if (status === "loading") openFirstResult.current = true
            if (isListShown) openGame(results[Math.max(activeIndex, 0)])
        }
    }

    const message = status === "loading"
        ? "Searching..."
        : status === "error"
        ? "Search failed, please try again."
        : results.length === 0
        ? "No games found."
        : results.length + (results.length === 1 ? " game found." : " games found.")

    return (
        <div 
            ref={containerRef} 
            className="relative w-full md:w-48 lg:w-64"
            onKeyDown={(e) => { if (e.key === "Escape") close() }}
        >
            <input
                type="text"
                value={search}
                onChange={(e) => { setSearch(e.target.value); setIsOpen(true) }}
                onFocus={() => setIsOpen(true)}
                onKeyDown={handleInputKeyDown}
                placeholder="Search games..."
                aria-label="Search games"
                role="combobox"
                aria-autocomplete="list"
                aria-expanded={isListShown}
                aria-controls={isListShown ? LIST_ID : undefined}
                aria-activedescendant={isListShown && activeIndex >= 0 ? optionId(activeIndex) : undefined}
                autoComplete="off"
                className="w-full px-2 py-1 text-sm text-white bg-mainDark border border-[#999999] rounded-lg focus:border-mainOrange focus:ring-0"
            />

            {/* Always on the page, so that screen readers announce it when the text changes. */}
            <p role="status" className="sr-only">
                {isDropdownShown ? message : ""}
            </p>

            {
                isDropdownShown
                ? <div 
                    id={LIST_ID}
                    role={isListShown ? "listbox" : undefined}
                    aria-label={isListShown ? "Search results" : undefined}
                    className="absolute z-50 top-full left-0 mt-1 w-full md:w-80 max-h-96 overflow-y-auto [scrollbar-width:thin] [scrollbar-color:#dd8500_transparent] bg-secondaryDark border border-mainOrange rounded-lg"
                >
                    {
                        !isListShown
                        ? <p className="p-2" aria-hidden="true">{message}</p>
                        : results.map((game, index) => (
                            <Link 
                                key={game.id} 
                                id={optionId(index)}
                                href={"/Game/" + game.slug} 
                                onClick={handleSelect}
                                role="option"
                                aria-selected={index === activeIndex}
                                tabIndex={-1}
                                className={`flex items-center gap-2 p-2 hover:text-mainOrange ${index === activeIndex ? "bg-black text-mainOrange" : ""}`}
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
