import sys
p=sys.argv[1]; s=open(p).read()
s=s.replace("""    private string $projectDir;
""","""    /** What visitors sent in forms. It is not part of the demo, so a repeated installation keeps it */
    private const TABLES_TO_KEEP = [
        'ezinfocollection',
        'ezinfocollection_attribute',
    ];

    private string $projectDir;
""",1)
s=s.replace("""     * (novaseo_meta). Dropping them first gives a repeated install the state of a fresh one.
""","""     * (novaseo_meta). Dropping them first gives a repeated install the state of a fresh one,
     * except for {@see self::TABLES_TO_KEEP}.
""",1)
s=s.replace("foreach (\\array_unique($matches[1]) as $table)","foreach (\\array_diff(\\array_unique($matches[1]), self::TABLES_TO_KEEP) as $table)",1)
s=s.replace("foreach (array_unique($matches[1]) as $table)","foreach (array_diff(array_unique($matches[1]), self::TABLES_TO_KEEP) as $table)",1)
open(p,'w').write(s)
