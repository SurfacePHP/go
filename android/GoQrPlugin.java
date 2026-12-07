package dev.surfacephp.go;

import android.Manifest;
import android.app.Activity;
import android.app.Dialog;
import android.content.pm.PackageManager;
import android.hardware.Camera;
import android.view.SurfaceHolder;
import android.view.SurfaceView;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;
import com.google.zxing.BarcodeFormat;
import com.google.zxing.BinaryBitmap;
import com.google.zxing.DecodeHintType;
import com.google.zxing.MultiFormatReader;
import com.google.zxing.PlanarYUVLuminanceSource;
import com.google.zxing.common.HybridBinarizer;
import dev.surfacephp.app.SurfacePlugin;
import java.util.Collections;
import java.util.EnumMap;
import java.util.Map;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.function.Consumer;
import org.json.JSONObject;

/** A user-initiated, on-device QR scanner. Camera frames never leave the phone. */
@SuppressWarnings("deprecation")
public final class GoQrPlugin implements SurfacePlugin {
    private static final int CAMERA_PERMISSION = 41051;
    private Activity activity;
    private Consumer<JSONObject> pending;
    private Dialog dialog;
    private Camera camera;
    private ExecutorService decoder;

    @Override
    public void call(Activity activity, String operation, JSONObject payload, Consumer<JSONObject> complete) {
        if (!"scan".equals(operation)) {
            complete.accept(result(false, "Unknown QR operation"));
            return;
        }
        if (pending != null) {
            complete.accept(result(false, "A QR scan is already open"));
            return;
        }
        this.activity = activity;
        pending = complete;
        if (activity.checkSelfPermission(Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
            activity.requestPermissions(new String[]{Manifest.permission.CAMERA}, CAMERA_PERMISSION);
        } else {
            open();
        }
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] results) {
        if (requestCode != CAMERA_PERMISSION || pending == null) return;
        if (results.length > 0 && results[0] == PackageManager.PERMISSION_GRANTED) open();
        else finish(false, "Camera permission was denied");
    }

    private void open() {
        decoder = Executors.newSingleThreadExecutor();
        dialog = new Dialog(activity);
        dialog.setTitle("Scan Surface Go QR");
        LinearLayout layout = new LinearLayout(activity);
        layout.setOrientation(LinearLayout.VERTICAL);
        TextView label = new TextView(activity);
        label.setText("Point the camera at the Surface Go pairing QR code");
        label.setPadding(24, 24, 24, 24);
        layout.addView(label);
        SurfaceView preview = new SurfaceView(activity);
        layout.addView(preview, new LinearLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT, 0, 1));
        Button cancel = new Button(activity);
        cancel.setText("Cancel");
        cancel.setOnClickListener(view -> finish(true, null));
        layout.addView(cancel);
        preview.getHolder().addCallback(new SurfaceHolder.Callback() {
            @Override public void surfaceCreated(SurfaceHolder holder) {
                if (pending == null) return;
                try {
                    camera = Camera.open();
                    Camera.Parameters parameters = camera.getParameters();
                    Camera.Size selected = parameters.getPreviewSize();
                    for (Camera.Size size : parameters.getSupportedPreviewSizes()) {
                        if (size.width == 640 && size.height == 480) {
                            selected = size;
                            break;
                        }
                    }
                    parameters.setPreviewSize(selected.width, selected.height);
                    if (parameters.getSupportedFocusModes().contains(Camera.Parameters.FOCUS_MODE_CONTINUOUS_PICTURE)) {
                        parameters.setFocusMode(Camera.Parameters.FOCUS_MODE_CONTINUOUS_PICTURE);
                    }
                    camera.setParameters(parameters);
                    camera.setDisplayOrientation(90);
                    camera.setPreviewDisplay(holder);
                    camera.startPreview();
                    nextFrame();
                } catch (Exception error) {
                    finish(false, "Camera is unavailable");
                }
            }
            @Override public void surfaceChanged(SurfaceHolder holder, int format, int width, int height) {}
            @Override public void surfaceDestroyed(SurfaceHolder holder) { releaseCamera(); }
        });
        dialog.setContentView(layout);
        dialog.setOnDismissListener(value -> finish(true, null));
        dialog.show();
        dialog.getWindow().setLayout(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT);
    }

    private void nextFrame() {
        if (camera == null || pending == null || decoder == null) return;
        camera.setOneShotPreviewCallback((data, source) -> {
            if (pending == null || decoder == null) return;
            Consumer<JSONObject> session = pending;
            Camera.Size size = source.getParameters().getPreviewSize();
            byte[] frame = data.clone();
            decoder.execute(() -> {
                String text = null;
                try {
                    Map<DecodeHintType, Object> hints = new EnumMap<>(DecodeHintType.class);
                    hints.put(DecodeHintType.POSSIBLE_FORMATS, Collections.singletonList(BarcodeFormat.QR_CODE));
                    hints.put(DecodeHintType.TRY_HARDER, true);
                    PlanarYUVLuminanceSource luminance = new PlanarYUVLuminanceSource(
                        frame, size.width, size.height, 0, 0, size.width, size.height, false);
                    text = new MultiFormatReader().decode(new BinaryBitmap(new HybridBinarizer(luminance)), hints).getText();
                } catch (Exception ignored) {}
                final String decoded = text;
                activity.runOnUiThread(() -> {
                    if (pending != session) return;
                    if (decoded != null) finish(true, decoded);
                    else nextFrame();
                });
            });
        });
    }

    private void releaseCamera() {
        if (camera != null) {
            Camera current = camera;
            camera = null;
            try {
                current.setPreviewCallback(null);
                current.stopPreview();
            } catch (RuntimeException ignored) {
            } finally {
                current.release();
            }
        }
    }

    @Override
    public void onHostStopped() {
        finish(true, null);
    }

    private void finish(boolean ok, String value) {
        Consumer<JSONObject> complete = pending;
        if (complete == null) return;
        pending = null;
        releaseCamera();
        if (decoder != null) {
            decoder.shutdownNow();
            decoder = null;
        }
        if (dialog != null) {
            Dialog current = dialog;
            dialog = null;
            current.dismiss();
        }
        complete.accept(result(ok, value));
    }

    private static JSONObject result(boolean ok, String value) {
        JSONObject object = new JSONObject();
        try {
            object.put("ok", ok);
            object.put(ok ? "value" : "error", value == null ? JSONObject.NULL : value);
        } catch (Exception impossible) { throw new IllegalStateException(impossible); }
        return object;
    }
}
