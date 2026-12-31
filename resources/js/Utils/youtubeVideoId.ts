// Accepts a video id or a full YouTube link. Returns null if there is no valid id.
export function youtubeVideoId(trailer: string | null | undefined): string | null {

    const value = (trailer ?? "").trim()
    const id = value.match(/(?:[?&]v=|youtu\.be\/|\/embed\/|\/shorts\/|\/live\/)([\w-]+)/)?.[1] ?? value

    return /^[\w-]{11}$/.test(id) ? id : null
}
