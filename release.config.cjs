module.exports = {
  // URL repo lu, pastikan username & nama repo benar
  repositoryUrl: "https://github.com/samidhalim/backend-facinsurance.git",

  // branch yang boleh rilis
  branches: [
    "main",
    "dev", // (opsional, kalo mau rilis dari dev juga)
  ],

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
    [
      "@semantic-release/github",
      {
        assets: [],
      },
    ],
  ],
};
