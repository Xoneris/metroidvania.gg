import Layout from "@/Layouts/Layout";
import { Head, Link } from "@inertiajs/react";

export default function NotFound() {

    const linkStyle = "p-2 px-4 border border-black bg-black text-mainOrange rounded-md transition-all hover:text-black hover:bg-mainOrange"

    return (
        <Layout>
            <Head>
                <title>Page not found</title>
            </Head>

            <section className="flex flex-col items-center gap-4 p-4 py-24 text-center">
                <h1 className="text-3xl font-bold">Page not found</h1>
                <p>This page or game doesn't exist. Try the search at the top of the page, or browse all games.</p>
                <div className="flex gap-4">
                    <Link href="/AllGames" className={linkStyle}>All Games</Link>
                    <Link href="/" className={linkStyle}>Home</Link>
                </div>
            </section>
        </Layout>
    )
}
