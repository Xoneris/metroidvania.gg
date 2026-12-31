import { useEffect, useRef, useState } from "react";

// Shows only the preview image at first, because the YouTube player is a very large download.
export default function TrailerPlayer({
        videoId, 
        title, 
        rounding = "rounded-xl",
    }:{
        videoId:string|null, 
        title:string, 
        rounding?:string,
}) {

    const [isPlaying, setIsPlaying] = useState<boolean>(false)
    const [image, setImage] = useState<"maxresdefault"|"hqdefault"|"none">(videoId ? "maxresdefault" : "none")
    const imageRef = useRef<HTMLImageElement>(null)

    // Not every video has a large preview, and videos that were deleted or made private have none.
    const tryNextImage = () => setImage(image === "maxresdefault" ? "hqdefault" : "none")

    // Instead of a missing preview, YouTube sends a grey image that is 120 pixels wide.
    const checkImage = () => {
        const img = imageRef.current
        if (img?.complete && img.naturalWidth <= 120) tryNextImage()
    }

    // The image can finish loading before React is ready to notice it.
    useEffect(checkImage, [])

    if (image === "none") {
        return (
            <div className={`w-full aspect-video border-black flex justify-center items-center text-center border ${rounding}`}>
                <span className="text-4xl">
                    Couldn't find a trailer :(
                </span>
            </div>
        )
    }

    if (isPlaying) {
        return (
            <iframe
                title={title + " trailer"}
                className={`aspect-video w-full ${rounding}`}
                src={"https://www.youtube.com/embed/" + videoId + "?autoplay=1"}
                allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                allowFullScreen
                autoFocus
            />
        )
    }

    return (
        <button
            type="button"
            onClick={() => setIsPlaying(true)}
            aria-label={"Play the " + title + " trailer"}
            className={`group relative block aspect-video w-full overflow-hidden bg-black ${rounding}`}
        >
            <img
                ref={imageRef}
                src={"https://i.ytimg.com/vi/" + videoId + "/" + image + ".jpg"}
                alt=""
                onLoad={checkImage}
                onError={tryNextImage}
                className="w-full h-full object-cover"
            />
            <span className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 flex justify-center items-center w-20 h-14 rounded-xl bg-black bg-opacity-80 text-white transition-all group-hover:text-mainOrange group-hover:scale-110">
                <svg viewBox="0 0 24 24" className="w-8 h-8 fill-current" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            </span>
        </button>
    )
}
