import { Fragment } from "react";

export default function StudioLinks({type, names}:{type:"developer"|"publisher", names:string[]}) {

    return (
        <>
            {
                names.map((name, index) => (
                    <Fragment key={name}>
                        {index > 0 && ", "}
                        <a href={`/${type}/${encodeURIComponent(name)}`} className="text-mainOrange font-bold hover:underline">
                            {name}
                        </a>
                    </Fragment>
                ))
            }
        </>
    )
}
