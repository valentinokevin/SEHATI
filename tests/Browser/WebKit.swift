import AppKit
import Foundation
import WebKit

@MainActor
final class Driver {
    private var views: [String: WKWebView] = [:]

    func run(_ command: [String: Any]) async throws -> Any {
        guard let name = command["context"] as? String else { throw CocoaError(.fileReadCorruptFile) }
        let view: WKWebView
        if let existing = views[name] {
            view = existing
        } else {
            let config = WKWebViewConfiguration()
            config.websiteDataStore = .nonPersistent()
            view = WKWebView(frame: NSRect(x: 0, y: 0, width: 1280, height: 960), configuration: config)
            views[name] = view
        }
        if let raw = command["url"] as? String {
            guard let url = URL(string: raw), url.scheme == "http", url.host == "127.0.0.1" else {
                throw CocoaError(.fileReadNoPermission)
            }
            view.load(URLRequest(url: url))
            for _ in 0..<150 {
                try await Task.sleep(for: .milliseconds(100))
                if !view.isLoading, view.url != nil { return view.url?.path ?? "" }
            }
            throw CocoaError(.fileReadUnknown)
        }

        if command["snapshot"] as? Bool == true {
            let snapshot = try await view.takeSnapshot(configuration: nil)
            guard let tiff = snapshot.tiffRepresentation, let bitmap = NSBitmapImageRep(data: tiff),
                  let png = bitmap.representation(using: .png, properties: [:]) else {
                throw CocoaError(.fileWriteUnknown)
            }
            return png.base64EncodedString()
        }

        guard let code = command["script"] as? String else { throw CocoaError(.fileReadCorruptFile) }
        return try await view.callAsyncJavaScript(code, arguments: command["args"] as? [String: Any] ?? [:],
            in: nil, contentWorld: .page) ?? NSNull()
    }
}

@main
struct BrowserHost {
    @MainActor
    static func main() {
        let app = NSApplication.shared
        let driver = Driver()
        DispatchQueue.global().async {
            while let line = readLine() {
                let pending = DispatchSemaphore(value: 0)
                Task { @MainActor in
                    let reply: [String: Any]
                    do {
                        guard let command = try JSONSerialization.jsonObject(with: Data(line.utf8)) as? [String: Any] else {
                            throw CocoaError(.fileReadCorruptFile)
                        }
                        reply = ["result": try await driver.run(command)]
                    } catch {
                        // The caller receives only a generic failure. JavaScript exceptions may contain input.
                        reply = ["error": String(describing: type(of: error))]
                    }
                    let encoded = (try? JSONSerialization.data(withJSONObject: reply)) ?? Data("{\"error\":\"encode\"}".utf8)
                    FileHandle.standardOutput.write(encoded + Data("\n".utf8))
                    pending.signal()
                }
                pending.wait()
            }
            DispatchQueue.main.async { app.stop(nil); exit(0) }
        }
        app.run()
    }
}
