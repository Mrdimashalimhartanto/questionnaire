// release.config.cjs
module.exports = {
    repositoryUrl: "https://github.com/samidhalim/backend-facinsurance.git",

    // branch yang boleh rilis
    branches: ["main", "dev"],

    // format tag
    tagFormat: "v${version}",

    plugins: [
        "@semantic-release/commit-analyzer",
        "@semantic-release/release-notes-generator",
        [
            "@semantic-release/changelog",
            {
                changelogFile: "CHANGELOG.md",
            },
        ],
        [
            "@semantic-release/git",
            {
                assets: ["CHANGELOG.md", "composer.json"],
                message:
                    "chore(release): ${nextRelease.version} [skip ci]\n\n${nextRelease.notes}",
            },
        ],
        // 👉 ini yang membuat GitHub Release
        [
            "@semantic-release/github",
            {
                assets: [],
            },
        ],
    ],
};
