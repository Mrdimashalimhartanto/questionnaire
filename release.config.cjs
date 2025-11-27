// release.config.cjs
module.exports = {
    repositoryUrl: "https://github.com/samidhalim/backend-facinsurance.git",

    // branch yang boleh rilis (ini contoh)
    branches: [
        "main", // release branch utama (stabil)
        {
            name: "dev",
            channel: "dev",
            prerelease: "dev",
        },
    ],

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
        // ❗ WAJIB: ini yang bikin GitHub Release card
        [
            "@semantic-release/github",
            {
                assets: [],
            },
        ],
    ],
};
