#!/usr/bin/env python3
"""Build an indexable production copy without changing the staging source."""

import argparse
import re
import shutil
from pathlib import Path
from xml.etree import ElementTree


DOMAIN = "https://worldofvibes.com"
SOURCE = Path(__file__).resolve().parents[1] / "public"
ROBOTS_META = re.compile(
    r'<meta\s+name=[\"\']robots[\"\']\s+content=[\"\'][^\"\']*[\"\']\s*/?>',
    re.IGNORECASE,
)
CANONICAL = re.compile(
    r'<link\s+rel=[\"\']canonical[\"\']\s+href=[\"\'][^\"\']*[\"\']\s*/?>',
    re.IGNORECASE,
)


def prepare(output):
    output = output.resolve()
    if output == SOURCE or SOURCE in output.parents or output in SOURCE.parents:
        raise ValueError("The production output must be outside the source directory.")
    if output.exists():
        raise FileExistsError("Use a new output directory; existing files are never replaced.")
    if any(path.is_symlink() for path in SOURCE.rglob("*")):
        raise ValueError("Source symlinks require review before publishing.")

    shutil.copytree(SOURCE, output, ignore=shutil.ignore_patterns(".DS_Store"))
    namespace = "http://www.sitemaps.org/schemas/sitemap/0.9"
    ElementTree.register_namespace("", namespace)
    sitemap = ElementTree.Element("{%s}urlset" % namespace)
    pages = sorted(output.rglob("index.html")) + sorted(output.rglob("index.php"))

    for page in pages:
        relative = page.parent.relative_to(output).as_posix()
        route = "/" if relative == "." else "/" + relative + "/"
        canonical = DOMAIN + route
        text = page.read_text(encoding="utf-8")
        if "</head>" not in text:
            raise ValueError("Missing HTML head: " + str(page))
        text = ROBOTS_META.sub('<meta name="robots" content="index, follow">', text)
        text = CANONICAL.sub("", text)
        text = text.replace("</head>", '  <link rel="canonical" href="' + canonical + '">\n</head>', 1)
        if re.search(r"noindex|nofollow", text, re.IGNORECASE):
            raise ValueError("Unexpected indexing restriction requires review: " + str(page))
        page.write_text(text, encoding="utf-8")
        entry = ElementTree.SubElement(sitemap, "{%s}url" % namespace)
        ElementTree.SubElement(entry, "{%s}loc" % namespace).text = canonical

    ElementTree.ElementTree(sitemap).write(
        output / "sitemap.xml", encoding="utf-8", xml_declaration=True
    )
    (output / "robots.txt").write_text(
        "User-agent: *\nAllow: /\n\nSitemap: " + DOMAIN + "/sitemap.xml\n",
        encoding="utf-8",
    )
    print("Prepared %d indexable pages in %s" % (len(pages), output))


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, required=True)
    prepare(parser.parse_args().output)
