// src/components/StartupSplashAnimation.tsx
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, Image, StyleSheet, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { UnefaColors } from '@/constants/theme';

interface StartupSplashAnimationProps {
  onFinish: () => void;
}

const SUBTITLE_TEXT = 'EXCELENCIA EDUCATIVA';

export function StartupSplashAnimation({ onFinish }: StartupSplashAnimationProps) {
  const navyBg = (UnefaColors as any)?.navy ?? 'rgb(51, 80, 173)';
  const goldAccent = (UnefaColors as any)?.gold ?? (UnefaColors as any)?.amber ?? '#F59E0B';

  const logoOpacity = useRef(new Animated.Value(0)).current;
  const logoScale = useRef(new Animated.Value(0.7)).current;

  const titleOpacity = useRef(new Animated.Value(0)).current;
  const titleTranslateY = useRef(new Animated.Value(14)).current;
  const dividerScaleX = useRef(new Animated.Value(0)).current;

  const [typedSubtitle, setTypedSubtitle] = useState('');
  const [showCursor, setShowCursor] = useState(false);

  const onFinishRef = useRef(onFinish);
  onFinishRef.current = onFinish;

  useEffect(() => {
    let isCancelled = false;
    let typingInterval: ReturnType<typeof setInterval> | null = null;
    let finishTimeout: ReturnType<typeof setTimeout> | null = null;

    Animated.sequence([
      // 1. Entrada pausada del logo
      Animated.parallel([
        Animated.timing(logoOpacity, {
          toValue: 1,
          duration: 900,
          easing: Easing.out(Easing.cubic),
          useNativeDriver: true,
        }),
        Animated.spring(logoScale, {
          toValue: 1,
          friction: 7,
          tension: 55,
          useNativeDriver: true,
        }),
      ]),
      // 2. Entrada más prolongada de "UNEFA" y la línea dorada
      Animated.parallel([
        Animated.timing(titleOpacity, {
          toValue: 1,
          duration: 750,
          easing: Easing.out(Easing.quad),
          useNativeDriver: true,
        }),
        Animated.timing(titleTranslateY, {
          toValue: 0,
          duration: 750,
          easing: Easing.out(Easing.quad),
          useNativeDriver: true,
        }),
        Animated.timing(dividerScaleX, {
          toValue: 1,
          duration: 800,
          easing: Easing.out(Easing.cubic),
          useNativeDriver: true,
        }),
      ]),
    ]).start(({ finished }) => {
      if (!finished || isCancelled) return;

      // 3. Escritura letra por letra más lenta de "EXCELENCIA EDUCATIVA"
      setShowCursor(true);
      let index = 0;

      typingInterval = setInterval(() => {
        if (isCancelled) return;
        index += 1;
        setTypedSubtitle(SUBTITLE_TEXT.slice(0, index));

        if (index >= SUBTITLE_TEXT.length) {
          if (typingInterval) clearInterval(typingInterval);

          // Pausa más larga al completar "EXCELENCIA EDUCATIVA" antes de pasar a la huella
          finishTimeout = setTimeout(() => {
            if (!isCancelled) {
              setShowCursor(false);
              onFinishRef.current();
            }
          }, 1500);
        }
      }, 115);
    });

    return () => {
      isCancelled = true;
      if (typingInterval) clearInterval(typingInterval);
      if (finishTimeout) clearTimeout(finishTimeout);
    };
  }, [dividerScaleX, logoOpacity, logoScale, titleOpacity, titleTranslateY]);

  useEffect(() => {
    if (!showCursor) return;
    const cursorTimer = setInterval(() => {
      setShowCursor((prev) => !prev);
    }, 380);
    return () => clearInterval(cursorTimer);
  }, [showCursor]);

  return (
    <View style={[styles.container, { backgroundColor: navyBg }]}>
      <StatusBar style="light" />

      <Animated.View
        style={[
          styles.logoWrapper,
          {
            opacity: logoOpacity,
            transform: [{ scale: logoScale }],
          },
        ]}>
        <Image
          source={require('../../assets/images/icon.png')}
          style={styles.logo}
          resizeMode="contain"
        />
      </Animated.View>

      <Animated.Text
        style={[
          styles.title,
          {
            opacity: titleOpacity,
            transform: [{ translateY: titleTranslateY }],
          },
        ]}>
        UNEFA
      </Animated.Text>

      <Animated.View
        style={[
          styles.divider,
          {
            backgroundColor: goldAccent,
            transform: [{ scaleX: dividerScaleX }],
          },
        ]}
      />

      <View style={styles.subtitleContainer}>
        <Text style={[styles.subtitle, { color: goldAccent }]}>
          {typedSubtitle}
          {typedSubtitle.length > 0 && typedSubtitle.length < SUBTITLE_TEXT.length ? (
            <Text style={styles.cursor}>{showCursor ? '|' : ' '}</Text>
          ) : null}
        </Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 24,
  },
  logoWrapper: {
    width: 132,
    height: 132,
    borderRadius: 32,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.16)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 20,
  },
  logo: {
    width: 104,
    height: 104,
  },
  title: {
    fontSize: 36,
    fontWeight: '900',
    letterSpacing: 5,
    color: '#ffffff',
    textAlign: 'center',
  },
  divider: {
    width: 56,
    height: 3,
    borderRadius: 999,
    marginTop: 10,
    marginBottom: 12,
  },
  subtitleContainer: {
    minHeight: 26,
    alignItems: 'center',
    justifyContent: 'center',
  },
  subtitle: {
    fontSize: 13,
    fontWeight: '800',
    letterSpacing: 2.8,
    textAlign: 'center',
  },
  cursor: {
    color: '#ffffff',
    fontWeight: '400',
  },
});