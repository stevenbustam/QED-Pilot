from flask import Flask, render_template, abort

app = Flask(__name__)

CONTEST_TREE = {
    "name": "Contest Collections",
    "type": "folder",
    "description": "Centralized archive of mathematics olympiad problems organized by competition and year.",
    "children": {
        "smo": {
            "name": "SMO Senior Section Round 1",
            "type": "folder",
            "flag": "sg",
            "description": "Senior Section Round 1 past papers.",
            "updated": "2026-12-26",
            "children": {
                "smo-senior-2026": {
                    "name": "SMO Senior R1 2026.pdf",
                    "type": "file",
                    "description": "Round 1 Problems",
                    "updated": "2026-12-26",
                    "meta": "25 Problems",
                },
                "smo-senior-2025": {
                    "name": "SMO Senior R1 2025.pdf",
                    "type": "file",
                    "description": "Round 1 Problems",
                    "updated": "2026-12-26",
                    "meta": "25 Problems",
                },
            },
        },
        "osn": {
            "name": "OSN-K (Olimpiade Sains Nasional - Tingkat Kota)",
            "type": "folder",
            "flag": "id",
            "description": "Indonesian National Science Olympiad (City Level) mathematics problems.",
            "updated": "2026-12-26",
            "children": {
                "osk-2026": {
                    "name": "OSK 2026",
                    "type": "folder",
                    "description": "National level problems and official solutions.",
                    "updated": "2026-12-26",
                    "children": {
                        "osn-2024-hari1": {
                            "name": "OSN 2024 Hari 1.pdf",
                            "type": "file",
                            "description": "4 Olympiad Problems",
                            "updated": "2024-08-28",
                            "meta": "4 Problems",
                        },
                        "osn-2024-hari2": {
                            "name": "OSN 2024 Hari 2.pdf",
                            "type": "file",
                            "description": "4 Olympiad Problems",
                            "updated": "2024-08-29",
                            "meta": "4 Problems",
                        },
                    },
                },
            },
        },
    },
}


@app.get("/")
def home():
    return render_template("index.html")


@app.get("/contests")
@app.get("/contests/<path:folder_path>")
def contests(folder_path=""):
    node = CONTEST_TREE
    breadcrumbs = [{"name": "Contest Collections", "path": ""}]
    current_parts = []

    if folder_path:
        for part in [p for p in folder_path.split("/") if p]:
            children = node.get("children", {})
            if part not in children or children[part].get("type") != "folder":
                abort(404)
            node = children[part]
            current_parts.append(part)
            breadcrumbs.append({"name": node["name"], "path": "/".join(current_parts)})

    items = []
    for slug, child in node.get("children", {}).items():
        child_path = f"{folder_path}/{slug}".strip("/") if folder_path else slug
        preview = []
        if child["type"] == "folder":
            for sub_slug, sub_child in child.get("children", {}).items():
                preview.append(
                    {
                        "name": sub_child["name"],
                        "type": sub_child["type"],
                        "path": f"{child_path}/{sub_slug}",
                    }
                )
        items.append(
            {
                "slug": slug,
                "name": child["name"],
                "type": child["type"],
                "description": child.get("description", ""),
                "updated": child.get("updated", ""),
                "meta": child.get("meta", f"{len(child.get('children', {}))} items")
                if child["type"] == "folder"
                else child.get("meta", "File"),
                "path": child_path,
                "flag": child.get("flag"),
                "preview": preview,
            }
        )

    # Sort folders first, preserving defined order
    items.sort(key=lambda x: 0 if x["type"] == "folder" else 1)

    return render_template(
        "contests.html",
        current_folder=node,
        breadcrumbs=breadcrumbs,
        items=items,
        parent_path="/".join(current_parts[:-1]) if current_parts else None,
        is_root=len(current_parts) == 0,
    )


if __name__ == "__main__":
    app.run(debug=True)