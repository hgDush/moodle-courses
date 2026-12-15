"""Small H5P package builder.

Builds content-only .h5p packages (no library code inside) for the H5P libraries that are
already installed on the GDTD-501 Moodle. Library versions and semantics are read from
h5plibs.json, an export of mdl_h5p_libraries (see README), so every field that the H5P editor
would fill with a default value is filled the same way here.
"""
import json
import os
import uuid
import zipfile
from PIL import Image as PILImage

AUTHORS = [
    {"name": "Prof. Dr. Dukagjin Leka (UKZ)", "role": "Author"},
    {"name": "Dr. Sc. Berat Dermaku (UKZ)", "role": "Author"},
    {"name": "Public University \"Kadri Zeka\" (UKZ), AGILE project", "role": "Originator"},
]
AUTHOR_COMMENTS = ("Built from the Module 3 package 'Digital Transformation and Global Governance' "
                   "(GDTD-501, UKZ, AGILE project - Twin Green & Digital Transition). "
                   "Licence of the package to be confirmed with the lecturer.")


class Lib:
    def __init__(self, libs_json):
        raw = open(libs_json, encoding="utf-8-sig").read().strip()
        self.libs = {}
        for l in json.loads(raw):
            v = tuple(int(x) for x in l["v"].split("."))
            cur = self.libs.get(l["m"])
            if cur is None or v > cur["ver"]:
                self.libs[l["m"]] = {"ver": v, "sem": json.loads(l["s"]) if l["s"] else [], "title": l.get("title", l["m"])}

    def ver(self, name):
        major, minor, _ = self.libs[name]["ver"]
        return f"{name} {major}.{minor}"

    def semantics(self, name):
        return self.libs[name]["sem"]


class Builder:
    """Fill parameters from semantics; collect image files and used libraries."""

    def __init__(self, lib: Lib, imgdir_alias="images"):
        self.lib = lib
        self.files = {}          # package path -> local path
        self.used = set()

    # ---------- media
    def image(self, local_path, name=None):
        name = name or os.path.basename(local_path)
        pkgpath = f"images/{name}"
        self.files[pkgpath] = local_path
        with PILImage.open(local_path) as im:
            w, h = im.size
        mime = "image/png" if name.lower().endswith(".png") else "image/jpeg"
        return {"path": pkgpath, "mime": mime, "width": w, "height": h, "copyright": {"license": "U"}}

    # ---------- semantics-driven filling
    def fill_fields(self, fields, params):
        params = params or {}
        out = {}
        for f in fields:
            name = f.get("name")
            val = self.fill_field(f, params.get(name))
            if val is not None:
                out[name] = val
        unknown = set(params) - {f.get("name") for f in fields}
        if unknown:
            raise ValueError(f"unknown parameter(s) {unknown}")
        return out

    def fill_field(self, f, value):
        t = f["type"]
        if t == "group":
            sub = f["fields"]
            if len(sub) == 1 and not f.get("isSubContent"):
                return self.fill_field(sub[0], value)          # one-field groups are stored flat
            return self.fill_fields(sub, value if isinstance(value, dict) else {})
        if t == "list":
            if value is None:
                return None if f.get("optional") else []
            return [self.fill_field(f["field"], item) for item in value]
        if t == "library":
            if value is None:
                return None
            return self.content(value["library"], value.get("params", {}), value.get("title", ""), sub=True,
                                allowed=f.get("options"))
        if value is not None:
            return value
        return f.get("default")

    def content(self, machine, params, title="", sub=False, allowed=None):
        verstr = self.lib.ver(machine)
        if allowed and verstr not in allowed:
            raise ValueError(f"{verstr} not allowed here: {allowed}")
        self.used.add(machine)
        filled = self.fill_fields(self.lib.semantics(machine), params)
        if not sub:
            return filled
        return {"library": verstr, "params": filled, "subContentId": str(uuid.uuid4()),
                "metadata": {"contentType": self.lib.libs[machine]["title"], "license": "U",
                             "title": title or machine.replace("H5P.", "")}}

    # ---------- package
    def package(self, machine, params, title, outfile):
        content = self.content(machine, params, title)
        major, minor, _ = self.lib.libs[machine]["ver"]
        deps = []
        for m in sorted(self.used):
            ma, mi, _ = self.lib.libs[m]["ver"]
            deps.append({"machineName": m, "majorVersion": ma, "minorVersion": mi})
        h5pjson = {
            "title": title, "language": "en", "mainLibrary": machine, "embedTypes": ["iframe"],
            "license": "U", "authors": AUTHORS, "authorComments": AUTHOR_COMMENTS,
            "preloadedDependencies": deps, "defaultLanguage": "en",
        }
        os.makedirs(os.path.dirname(outfile), exist_ok=True)
        with zipfile.ZipFile(outfile, "w", zipfile.ZIP_DEFLATED) as z:
            z.writestr("h5p.json", json.dumps(h5pjson, ensure_ascii=False, indent=1))
            z.writestr("content/content.json", json.dumps(content, ensure_ascii=False))
            for pkgpath, local in self.files.items():
                z.write(local, f"content/{pkgpath}")
        return outfile


# ---------- small helpers used by the element scripts
def text(html, title=""):
    return {"library": "H5P.AdvancedText", "params": {"text": html}, "title": title}


def p(s):
    return f"<p>{s}</p>"
