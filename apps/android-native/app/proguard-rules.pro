# Add project specific ProGuard rules here. kotlinx.serialization and
# Retrofit both need keep rules under R8 full mode; add them when the
# first release build fails.

# Preserve line numbers so crashes remain decodable in Play Console.
-keepattributes SourceFile,LineNumberTable
-renamesourcefileattribute SourceFile
